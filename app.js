// Constants
const CHUNK_SIZE = 5 * 1024 * 1024; // 5MB chunks
const MAX_PARALLEL = 5;
const MAX_FILE_SIZE = 100 * 1024 * 1024; // 100MB
const ALLOWED_TYPES = [
  // Audio types
  "audio/mpeg",
  "audio/mp3",
  "audio/wav",
  "audio/x-wav",
  "audio/flac",
  "audio/ogg",
  "audio/mp4",
  "audio/aac",
  // Video types
  "video/mp4",
  "video/avi",
  "video/x-msvideo",
  "video/mov",
  "video/quicktime",
  "video/wmv",
  "video/flv",
  "video/webm",
  "video/mkv",
  "video/x-matroska",
];

// State
let paused = false;
let canceled = false;
let fileRef = null;
let totalChunks = 0;
let uploadedChunks = new Set();
let activeUploads = 0;
let startTime = null;
let uploadedBytes = 0;

let currentPage = 1;
let currentSearch = "";
let playlist = [];
let currentIndex = 0;
let hasMoreResults = true;

// DOM Elements
const dropZone = document.getElementById("dropZone");
const fileInput = document.getElementById("fileInput");
const progress = document.getElementById("progress");
const progressSection = document.getElementById("progressSection");
const statusText = document.getElementById("status");
const speedText = document.getElementById("speed");
const percentText = document.getElementById("percent");
const fileNameText = document.getElementById("fileName");
const timeRemainingText = document.getElementById("timeRemaining");
const audioList = document.getElementById("audioList");
const player = document.getElementById("player");
const pauseBtn = document.getElementById("pauseBtn");
const resumeBtn = document.getElementById("resumeBtn");

// ========== Notifications ==========
function showNotification(message, type = "info") {
  const container = document.getElementById("notificationContainer");
  const notification = document.createElement("div");
  notification.className = `notification ${type}`;
  notification.textContent = message;
  container.appendChild(notification);

  setTimeout(() => {
    notification.style.opacity = "0";
    setTimeout(() => notification.remove(), 300);
  }, 4000);
}

// ========== File Validation ==========
function validateFile(file) {
  if (!file) {
    showNotification("Please select a file", "error");
    return false;
  }

  if (file.size > MAX_FILE_SIZE) {
    showNotification(`File too large. Max size: 100MB`, "error");
    return false;
  }

  if (!ALLOWED_TYPES.includes(file.type)) {
    showNotification(
      "Invalid file type. Allowed: Audio (MP3, WAV, FLAC, OGG) and Video (MP4, AVI, MOV, WMV, FLV, WebM, MKV)",
      "error",
    );
    return false;
  }

  return true;
}

// ========== Drag & Drop ==========
dropZone.addEventListener("dragover", (e) => {
  e.preventDefault();
  dropZone.classList.add("dragover");
});

dropZone.addEventListener("dragleave", () => {
  dropZone.classList.remove("dragover");
});

dropZone.addEventListener("drop", (e) => {
  e.preventDefault();
  dropZone.classList.remove("dragover");

  if (e.dataTransfer.files.length > 0) {
    const file = e.dataTransfer.files[0];
    if (validateFile(file)) {
      initUpload(file);
    }
  }
});

dropZone.addEventListener("click", () => fileInput.click());
fileInput.addEventListener("change", (e) => {
  console.log("File input changed, files:", e.target.files);
  const file = e.target.files[0];
  console.log("Selected file:", file);
  if (file && validateFile(file)) {
    initUpload(file);
  }
});

// ========== Upload Functions ==========
async function initUpload(file) {
  console.log("initUpload called with file:", file);
  console.log(
    "File name:",
    file.name,
    "Size:",
    file.size,
    "Type:",
    file.type,
  );

  fileRef = file;
  paused = false;
  canceled = false;
  uploadedChunks.clear();
  uploadedBytes = 0;
  startTime = Date.now();

  totalChunks = Math.ceil(file.size / CHUNK_SIZE);
  console.log("Total chunks calculated:", totalChunks);

  progressSection.classList.add("active");
  showNotification(`Starting upload of "${file.name}"`, "info");

  try {
    let res = await fetch(
      "check_chunks.php?fileName=" + encodeURIComponent(file.name),
    );
    let data = await res.json();

    console.log("Check chunks response:", data);

    (data.uploaded || []).forEach((i) => {
      uploadedChunks.add(i);
      uploadedBytes += Math.min(CHUNK_SIZE, file.size - i * CHUNK_SIZE);
    });

    console.log("Already uploaded chunks:", Array.from(uploadedChunks));
    console.log("Total chunks needed:", totalChunks);

    updateUI();
    if (uploadedChunks.size < totalChunks) {
      processQueue();
    } else {
      console.log("All chunks already uploaded, merging...");
      await mergeFile();
    }
  } catch (error) {
    console.error("Failed to check chunks:", error);
    showNotification(
      "Failed to initialize upload: " + error.message,
      "error",
    );
  }
}

async function processQueue() {
  if (canceled) return;

  while (activeUploads < MAX_PARALLEL && !canceled && !paused) {
    let next = getNextChunk();
    if (next === null) break;
    uploadChunk(next);
  }

  if (uploadedChunks.size === totalChunks && activeUploads === 0) {
    await mergeFile();
    loadAudios();
  }
}

function getNextChunk() {
  for (let i = 0; i < totalChunks; i++) {
    if (!uploadedChunks.has(i)) return i;
  }
  return null;
}

async function uploadChunk(i) {
  if (paused || canceled) return;

  if (!fileRef) {
    console.error("fileRef is null in uploadChunk");
    return;
  }

  activeUploads++;

  const start = i * CHUNK_SIZE;
  const end = Math.min(start + CHUNK_SIZE, fileRef.size);
  const chunk = fileRef.slice(start, end);
  const chunkSize = end - start;

  console.log(
    `Chunk ${i}: start=${start}, end=${end}, size=${chunkSize}, fileSize=${fileRef.size}`,
  );

  if (chunkSize === 0) {
    console.error(`Chunk ${i} has size 0, skipping`);
    activeUploads--;
    return;
  }

  let formData = new FormData();
  const fileChunk = new File([chunk], `chunk_${i}`, { type: fileRef.type });
  formData.append("file", fileChunk);
  formData.append("chunkIndex", i);
  formData.append("totalChunks", totalChunks);
  formData.append("fileName", fileRef.name);

  console.log("FormData contents:");
  for (let [key, value] of formData.entries()) {
    if (key === "file") {
      console.log(
        `${key}: ${value.name} (${value.size} bytes, type: ${value.type})`,
      );
    } else {
      console.log(`${key}: ${value}`);
    }
  }

  try {
    console.log("Uploading chunk", i, "of", totalChunks);
    const response = await fetch("upload.php", {
      method: "POST",
      body: formData,
    });
    console.log("HTTP Response status:", response.status);
    console.log("HTTP Response headers:", [
      ...response.headers.entries(),
    ]);

    const responseText = await response.text();
    console.log("Raw server response:", responseText);

    let result;
    try {
      result = JSON.parse(responseText);
    } catch (e) {
      console.error("Failed to parse response as JSON:", e);
      throw new Error(`Server returned invalid JSON: ${responseText.substring(0, 200)}`);
    }

    console.log("Parsed server response:", result);

    if (!response.ok || result.error || result.status !== "ok") {
      throw new Error(
        result.error ||
          result.message ||
          `HTTP ${response.status}: ${response.statusText}`,
      );
    }

    uploadedChunks.add(i);
    uploadedBytes += chunkSize;
    console.log("Successfully uploaded chunk", i);
    updateUI();
  } catch (error) {
    console.error("Failed to upload chunk", i, ":", error);
    if (!canceled) {
      setTimeout(() => uploadChunk(i), 1000);
    }
  }

  activeUploads--;
  processQueue();
}

async function mergeFile() {
  try {
    statusText.textContent = "Merging file...";
    let res = await fetch("merge.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({
        fileName: fileRef.name,
        totalChunks,
      }),
    });

    let data = await res.json();

    if (res.ok && data.status === "merged") {
      showNotification(
        `✓ "${fileRef.name}" uploaded successfully!`,
        "success",
      );
      statusText.textContent = "Completed!";
      setTimeout(() => {
        progressSection.classList.remove("active");
        fileInput.value = "";
      }, 2000);
    } else {
      let errorMsg =
        data.error || data.message || "Unknown error during merge";
      showNotification("Merge error: " + errorMsg, "error");
      statusText.textContent = "Merge failed!";
      console.error("Merge error:", data);
    }
  } catch (error) {
    showNotification("Merge error: " + error.message, "error");
    statusText.textContent = "Merge failed!";
    console.error("Merge exception:", error);
  }
}

// ========== Controls ==========
function pauseUpload() {
  paused = true;
  pauseBtn.style.display = "none";
  resumeBtn.style.display = "inline-flex";
  statusText.textContent = "Paused";
  showNotification("Upload paused", "warning");
}

function resumeUpload() {
  paused = false;
  pauseBtn.style.display = "inline-flex";
  resumeBtn.style.display = "none";
  statusText.textContent = "Uploading...";
  showNotification("Upload resumed", "info");
  processQueue();
}

function cancelUpload() {
  canceled = true;
  paused = false;
  progressSection.classList.remove("active");
  fileInput.value = "";
  showNotification("Upload canceled", "warning");
}

// ========== UI Updates ==========
function updateUI() {
  let percent = (uploadedChunks.size / totalChunks) * 100;
  progress.style.width = percent + "%";
  percentText.textContent = Math.floor(percent) + "%";

  let elapsed = (Date.now() - startTime) / 1000;
  let speed = uploadedBytes / 1024 / 1024 / (elapsed || 1);
  let remaining = totalChunks - uploadedChunks.size;
  let timeLeft = (remaining * CHUNK_SIZE) / 1024 / 1024 / (speed || 1);

  statusText.textContent =
    uploadedChunks.size + "/" + totalChunks + " chunks";
  speedText.textContent = speed.toFixed(2) + " MB/s";
  timeRemainingText.textContent = formatTime(timeLeft);
}

function formatTime(seconds) {
  let min = Math.floor(seconds / 60);
  let sec = Math.floor(seconds % 60);
  return `${min}:${sec.toString().padStart(2, "0")}`;
}

// ========== File Management ==========
async function loadAudios() {
  try {
    let res = await fetch(
      `get_audio.php?page=${currentPage}&search=${encodeURIComponent(currentSearch)}`,
    );
    let data = await res.json();

    audioList.innerHTML = "";

    if (data.error) {
      showNotification("Error: " + data.error, "error");
      audioList.innerHTML = `
          <div class="empty">
              <div class="empty-icon">⚠️</div>
              <p>Error loading files: ${escapeHtml(data.error)}</p>
          </div>
      `;
      hasMoreResults = false;
      updatePagination();
      return;
    }

    if (!Array.isArray(data) || data.length === 0) {
      audioList.innerHTML = `
          <div class="empty">
              <div class="empty-icon">📁</div>
              <p>No media files found</p>
          </div>
      `;
      hasMoreResults = false;
      updatePagination();
      return;
    }

    hasMoreResults = data.length >= 10;
    playlist = data;

    data.forEach((file, index) => {
      let div = document.createElement("div");
      div.className = "audio-card";

      const fileName = file.file_name.toLowerCase();
      const isVideo = /\.(mp4|avi|mov|wmv|flv|webm|mkv)$/i.test(fileName);
      const icon = isVideo ? "🎥" : "🎵";
      const fileType = isVideo ? "Video" : "Audio";

      const duration = file.duration
        ? formatTime(file.duration)
        : "Unknown";

      div.innerHTML = `
          <div class="audio-thumb">
              <div class="thumb-icon">${icon}</div>
              <div class="thumb-label">${fileType}</div>
          </div>
          <div class="audio-info">
              <div class="name">${escapeHtml(file.file_name)}</div>
              <div class="meta">Type: ${fileType} | Uploaded: ${new Date(file.created_at).toLocaleDateString()} | Status: <strong>${file.status || "complete"}</strong></div>
          </div>
          <div class="audio-actions">
              <button class="btn btn-primary" onclick="playFromPlaylist(${index})" title="Play">▶</button>
              <button class="btn btn-danger" onclick="stopPlayback()" title="Stop">⏹</button>
              <button class="btn btn-primary" onclick="downloadFile('${escapeHtml(file.file_name)}')" title="Download">⬇</button>
              <button class="btn btn-danger" onclick="deleteFile('${escapeHtml(file.file_name)}', this)" title="Delete">🗑</button>
          </div>
      `;

      audioList.appendChild(div);
    });

    updatePagination();
  } catch (error) {
    showNotification("Failed to load files: " + error.message, "error");
    audioList.innerHTML = `<p style='color:#ef4444; text-align:center;'>Error loading files: ${escapeHtml(error.message)}</p>`;
    hasMoreResults = false;
    updatePagination();
  }
}

function escapeHtml(text) {
  const div = document.createElement("div");
  div.textContent = text;
  return div.innerHTML;
}

function updatePagination() {
  const paginationDiv = document.getElementById("pagination");
  paginationDiv.innerHTML = `
    <button class="btn btn-primary" onclick="prevPage()" ${currentPage <= 1 ? "disabled" : ""}>← Previous</button>
    <span style="align-self: center; color: var(--text-muted);">Page ${currentPage}</span>
    <button class="btn btn-primary" onclick="nextPage()" ${!hasMoreResults ? "disabled" : ""}>Next →</button>
`;
}

function searchFiles() {
  currentSearch = document.getElementById("search").value;
  currentPage = 1;
  hasMoreResults = true;
  loadAudios();
}

function nextPage() {
  currentPage++;
  loadAudios();
}

function prevPage() {
  if (currentPage > 1) {
    currentPage--;
    loadAudios();
  }
}

function refreshList() {
  currentSearch = "";
  document.getElementById("search").value = "";
  currentPage = 1;
  hasMoreResults = true;
  loadAudios();
}

function downloadFile(fileName) {
  const link = document.createElement("a");
  link.href =
    "stream.php?file=" + encodeURIComponent(fileName) + "&download=1";
  link.download = fileName;
  link.click();
}

async function deleteFile(fileName, button) {
  if (!confirm(`Are you sure you want to delete "${fileName}"?`)) {
    return;
  }

  button.disabled = true;
  button.textContent = "...";

  try {
    const response = await fetch("delete.php?fileName=" + encodeURIComponent(fileName), {
      method: "DELETE",
    });

    const data = await response.json();

    if (response.ok && data.status === "deleted") {
      showNotification(`"${fileName}" deleted successfully`, "success");
      if (button.closest(".audio-card")) {
        button.closest(".audio-card").remove();
      }
      if (playlist) {
        const index = playlist.findIndex(f => f.file_name === fileName);
        if (index > -1) {
          playlist.splice(index, 1);
        }
      }
    } else {
      throw new Error(data.error || "Failed to delete file");
    }
  } catch (error) {
    showNotification("Delete failed: " + error.message, "error");
    button.disabled = false;
    button.textContent = "🗑 Delete";
  }
}

// ========== Player ==========
function playAudio(file) {
  const isVideo = /\.(mp4|avi|mov|wmv|flv|webm|mkv)$/i.test(
    file.toLowerCase(),
  );
  const playerType = document.getElementById("player-type");

  player.src = "stream.php?file=" + encodeURIComponent(file);

  if (isVideo) {
    player.style.display = "block";
    playerType.textContent = "Video File";
  } else {
    player.style.display = "block";
    playerType.textContent = "Audio File";
  }

  player.play();
}

function playFromPlaylist(index) {
  currentIndex = index;
  playAudio(playlist[index].file_name);
  showNotification(`Now playing: ${playlist[index].file_name}`, "info");
}

function stopPlayback() {
  if (player) {
    player.pause();
    player.currentTime = 0;
    showNotification("Playback stopped", "info");
  }
}

player.addEventListener("ended", () => {
  currentIndex++;
  if (currentIndex < playlist.length) {
    playFromPlaylist(currentIndex);
  }
});

// ========== Init ==========
loadAudios();