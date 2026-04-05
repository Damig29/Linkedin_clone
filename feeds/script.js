window.addEventListener("load", function () {
  setTimeout(() => {
    const loader = document.querySelector(".loader");

    const wrapper = document.querySelector("#wrapper");
    loader.style.opacity = "0";

    //wait for fade-out to finish before removing from display
    setTimeout(() => {
      loader.style.display = "none";
      wrapper.style.display = "block";

      //Trigger fade-in
      setTimeout(() => {
        wrapper.style.opacity = "1";
      }, 50);
    }, 500);
  }, 1500);
});

// Toggle dropdown menu
function toggleDropdown() {
  const dropdown = document.querySelector(".profile-dropdown");
  dropdown.classList.toggle("show");
}
// Close the dropdown if the user clicks outside of it
window.onclick = function (event) {
  if (!event.target.matches(".dropbtn")) {
    const dropdowns = document.getElementsByClassName("profile-dropdown");
    for (let i = 0; i < dropdowns.length; i++) {
      const openDropdown = dropdowns[i];
      if (openDropdown.classList.contains("show")) {
        openDropdown.classList.remove("show");
      }
    }
  }
};

// Like button functionality
const likeBtn = document.getElementById("likeBtn");

likeBtn.addEventListener("click", function () {
  this.classList.toggle("active");
});

// "...more" functionality
const moreTrigger = document.getElementById("more-trigger");
const extendedContent = document.getElementById("extended-content");

moreTrigger.addEventListener("click", function () {
  // Show the extended content
  extendedContent.style.display = "block";

  // Hide the "...more" text
  this.style.display = "none";
});

// Follow button functionality
const followBtn = document.getElementById("followBtn");
const followText = document.getElementById("followText");

followBtn.addEventListener("click", function () {
  this.classList.toggle("following");

  if (this.classList.contains("following")) {
    followText.textContent = "Following";
  } else {
    followText.textContent = "Follow";
  }
});

document.addEventListener("DOMContentLoaded", function () {
  // Toggle messaging widget
  const messagingHeader = document.querySelector(".messaging-header");
  const messagingContent = document.querySelector(".messaging-content");
  const toggleBtn = document.querySelector(".toggle-btn i");
  let messagingOpen = true;

  messagingHeader.addEventListener("click", function () {
    messagingOpen = !messagingOpen;

    if (messagingOpen) {
      messagingContent.style.display = "none";
      toggleBtn.className = "fas fa-chevron-up";
    } else {
      messagingContent.style.display = "block";
      toggleBtn.className = "fas fa-chevron-down";
    }
  });

  // Show more buttons functionality
  const showMoreButtons = document.querySelectorAll(".show-more-btn");

  showMoreButtons.forEach((button) => {
    button.addEventListener("click", function () {
      const sectionContent = this.previousElementSibling;
      const hiddenItems = sectionContent.querySelectorAll(".hidden-item");

      if (hiddenItems.length > 0) {
        hiddenItems.forEach((item) => {
          item.classList.remove("hidden-item");
        });

        this.innerHTML = 'Show less <i class="fas fa-chevron-up"></i>';
      } else {
        const items = sectionContent.children;

        // Hide items after the first 2
        for (let i = 2; i < items.length; i++) {
          items[i].classList.add("hidden-item");
        }

        // Update the button text based on the section
        if (this.parentElement.classList.contains("experience-section")) {
          this.innerHTML =
            'Show all experiences (4) <i class="fas fa-chevron-down"></i>';
        } else if (this.parentElement.classList.contains("skills-section")) {
          this.innerHTML =
            'Show all skills (12) <i class="fas fa-chevron-down"></i>';
        } else if (
          this.parentElement.classList.contains("recommendations-section")
        ) {
          this.innerHTML =
            'Show all recommendations (3) <i class="fas fa-chevron-down"></i>';
        }
      }
    });
  });

  // Sticky header on scroll
  const header = document.querySelector(".header");
  let lastScrollTop = 0;

  window.addEventListener("scroll", function () {
    const scrollTop = window.pageYOffset || document.documentElement.scrollTop;

    if (scrollTop > lastScrollTop) {
      // Scrolling down
      if (scrollTop > 100) {
        header.classList.add("header-hidden");
      }
    } else {
      // Scrolling up
      header.classList.remove("header-hidden");
    }

    lastScrollTop = scrollTop;
  });

  // Add CSS for header animation
  const style = document.createElement("style");
  style.innerHTML = `
        .header-hidden {
            transform: translateY(-100%);
            transition: transform 0.3s ease-in-out;
        }
        
        .header {
            transform: translateY(0);
            transition: transform 0.3s ease-in-out;
        }
        
        .hidden-item {
            display: none;
        }
    `;
  document.head.appendChild(style);

  // Simulate loading more content
  function simulateLoading(button) {
    button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Loading...';
    button.disabled = true;

    setTimeout(() => {
      button.innerHTML = 'Show less <i class="fas fa-chevron-up"></i>';
      button.disabled = false;
    }, 1500);
  }

  // Add event listeners for edit buttons
  const editButtons = document.querySelectorAll(".edit-btn");

  editButtons.forEach((button) => {
    button.addEventListener("click", function () {
      const sectionTitle =
        this.closest(".section-header").querySelector("h2").textContent;
      alert(`Edit ${sectionTitle} section`);
    });
  });

  // Add event listeners for add buttons
  const addButtons = document.querySelectorAll(".add-btn");

  addButtons.forEach((button) => {
    button.addEventListener("click", function () {
      const sectionTitle =
        this.closest(".section-header").querySelector("h2").textContent;
      alert(`Add to ${sectionTitle} section`);
    });
  });

  // Profile photo hover effect
  const profilePhoto = document.querySelector(".profile-photo img");

  profilePhoto.addEventListener("mouseenter", function () {
    this.style.opacity = "0.9";
  });

  profilePhoto.addEventListener("mouseleave", function () {
    this.style.opacity = "1";
  });

  // Follow buttons functionality
  const followButtons = document.querySelectorAll(
    '.btn-outline:contains("Follow")'
  );

  followButtons.forEach((button) => {
    button.addEventListener("click", function () {
      if (this.innerHTML.includes("Follow")) {
        this.innerHTML = '<i class="fas fa-check"></i> Following';
        this.style.backgroundColor = "#0a66c2";
        this.style.color = "white";
        this.style.borderColor = "#0a66c2";
      } else {
        this.innerHTML = '<i class="fas fa-plus"></i> Follow';
        this.style.backgroundColor = "white";
        this.style.color = "rgba(0, 0, 0, 0.6)";
        this.style.borderColor = "rgba(0, 0, 0, 0.6)";
      }
    });
  });

  // Polyfill for :contains selector
  jQuery.expr[":"].contains = function (a, i, m) {
    return jQuery(a).text().toUpperCase().indexOf(m[3].toUpperCase()) >= 0;
  };
});

function toggleDropdown() {
  const dropdown = document.querySelector(".profile-dropdown");
  dropdown.classList.toggle("show");
}
// Close the dropdown if the user clicks outside of it
window.onclick = function (event) {
  if (!event.target.matches(".dropbtn")) {
    const dropdowns = document.getElementsByClassName("profile-dropdown");
    for (let i = 0; i < dropdowns.length; i++) {
      const openDropdown = dropdowns[i];
      if (openDropdown.classList.contains("show")) {
        openDropdown.classList.remove("show");
      }
    }
  }
};

// Get DOM elements
const postButton = document.getElementById("postButton");
const myNewButton = document.getElementById("myNewButton");
const modalOverlay = document.getElementById("modalOverlay");
const closeButton = document.getElementById("closeButton");
const postTextarea = document.getElementById("postTextarea");
const submitPost = document.getElementById("submitPost");
const charCount = document.getElementById("charCount");
const imageInput = document.getElementById("imageInput");
const photoButton = document.getElementById("photoButton");
const imagePreviewContainer = document.getElementById("imagePreviewContainer");
const imagePreview = document.getElementById("imagePreview");
const uploadProgress = document.getElementById("uploadProgress");
const progressBar = document.getElementById("progressBar");

// Store uploaded image
let uploadedImage = null;
const maxFileSize = 10 * 1024 * 1024; // 10MB

// Open modal
postButton.addEventListener("click", () => {
  modalOverlay.classList.add("active");
  document.body.style.overflow = "hidden";
  setTimeout(() => {
    postTextarea.focus();
  }, 100);
});

// Close modal function
function closeModal() {
  modalOverlay.classList.remove("active");
  document.body.style.overflow = "auto";
  postTextarea.value = "";
  clearImage();
  updateCharCount();
  updateSubmitButton();
}

// Close modal events
closeButton.addEventListener("click", closeModal);

modalOverlay.addEventListener("click", (e) => {
  if (e.target === modalOverlay) {
    closeModal();
  }
});

document.addEventListener("keydown", (e) => {
  if (e.key === "Escape" && modalOverlay.classList.contains("active")) {
    closeModal();
  }
});

// Update character count
function updateCharCount() {
  const count = postTextarea.value.length;
  charCount.textContent = count;

  if (count > 2700) {
    charCount.style.color = "#d11124";
  } else if (count > 2400) {
    charCount.style.color = "#f5c75d";
  } else {
    charCount.style.color = "#666";
  }
}

// Update submit button state
function updateSubmitButton() {
  const hasContent =
    postTextarea.value.trim().length > 0 || uploadedImage !== null;
  submitPost.disabled = !hasContent;
}

// Textarea event listeners
postTextarea.addEventListener("input", () => {
  updateCharCount();
  updateSubmitButton();
});

postTextarea.addEventListener("input", function () {
  this.style.height = "auto";
  this.style.height = Math.min(this.scrollHeight, 400) + "px";
});

// Image upload functionality
function showImagePreview() {
  imagePreviewContainer.classList.add("active");
}

function hideImagePreview() {
  imagePreviewContainer.classList.remove("active");
}

function clearImage() {
  uploadedImage = null;
  imagePreview.innerHTML = "";
  hideImagePreview();
}

function validateFile(file) {
  if (!file.type.startsWith("image/")) {
    alert("Please select only image files.");
    return false;
  }

  if (file.size > maxFileSize) {
    alert("File size must be less than 10MB.");
    return false;
  }

  return true;
}

function addImagePreview(file, dataUrl) {
  imagePreview.innerHTML = ""; // Clear previous image

  const img = document.createElement("img");
  img.src = dataUrl;
  img.className = "preview-image";
  img.alt = file.name;

  const removeBtn = document.createElement("button");
  removeBtn.className = "remove-image";
  removeBtn.innerHTML = "×";
  removeBtn.title = "Remove image";

  removeBtn.addEventListener("click", () => {
    clearImage();
    updateSubmitButton();
  });

  imagePreview.appendChild(img);
  imagePreview.appendChild(removeBtn);
}

function simulateUploadProgress() {
  uploadProgress.classList.add("active");
  let progress = 0;

  const interval = setInterval(() => {
    progress += Math.random() * 30;
    if (progress >= 100) {
      progress = 100;
      clearInterval(interval);
      setTimeout(() => {
        uploadProgress.classList.remove("active");
        progressBar.style.width = "0%";
      }, 500);
    }
    progressBar.style.width = progress + "%";
  }, 100);
}

function handleFile(file) {
  if (!validateFile(file)) return;

  simulateUploadProgress();

  const reader = new FileReader();
  reader.onload = (e) => {
    uploadedImage = {
      file: file,
      dataUrl: e.target.result,
      name: file.name,
      size: file.size,
    };

    addImagePreview(file, e.target.result);
    showImagePreview();
    updateSubmitButton();
  };
  reader.readAsDataURL(file);
}

// File input change event
imageInput.addEventListener("change", (e) => {
  if (e.target.files.length > 0) {
    handleFile(e.target.files[0]);
    e.target.value = ""; // Reset input
  }
});

// Photo button click - directly open file explorer
photoButton.addEventListener("click", () => {
  imageInput.click();
});

// Submit post
submitPost.addEventListener("click", () => {
  const postContent = postTextarea.value.trim();

  if (postContent || uploadedImage) {
    let message = "Post submitted successfully!\n\n";

    if (postContent) {
      message += `Content: "${postContent}"\n\n`;
    }

    if (uploadedImage) {
      message += `Image: ${uploadedImage.name} (${(
        uploadedImage.size /
        1024 /
        1024
      ).toFixed(2)}MB)\n`;
    }

    alert(message);
    closeModal();
  }
});

// Media option clicks (except photo)
document.querySelectorAll(".media-option:not(.photo)").forEach((option) => {
  option.addEventListener("click", () => {
    const type = option.textContent.trim();
    alert(`${type} feature would be implemented here!`);
  });
});

// Visibility selector click
document.querySelector(".visibility-selector").addEventListener("click", () => {
  alert("Visibility settings would open here!");
});

// Setting options
document.querySelectorAll(".setting-option").forEach((option) => {
  option.addEventListener("click", () => {
    if (option.textContent === "🕐") {
      alert("Schedule post feature would be implemented here!");
    } else if (option.textContent === "⚙️") {
      alert("Additional settings would open here!");
    }
  });
});

// Initialize
updateCharCount();
updateSubmitButton();