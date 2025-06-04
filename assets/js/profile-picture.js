function initializeProfilePicture() {
    // Clean up existing event listeners to avoid duplicates
    const containers = document.querySelectorAll('.profile-picture-container');
    containers.forEach(container => {
        const newContainer = container.cloneNode(true);
        container.parentNode.replaceChild(newContainer, container);
    });

    // Initialize profile picture handling
    document.querySelectorAll('.profile-picture-container').forEach(container => {
        const fileInput = container.querySelector('.profile-picture-input');
        const preview = container.querySelector('.profile-picture-preview');
        const modifyOverlay = container.querySelector('.modify-overlay');

        if (fileInput && preview) {
            // Handle clicks on the container
            container.addEventListener('click', function(e) {
                if (!fileInput.contains(e.target)) {
                    fileInput.click();
                }
            });

            // Handle clicks on the modify overlay
            if (modifyOverlay) {
                modifyOverlay.addEventListener('click', function(e) {
                    e.stopPropagation();
                    fileInput.click();
                });
            }

            // Handle file input changes
            fileInput.addEventListener('change', function() {
                const file = this.files[0];
                if (file) {
                    const maxSize = 5 * 1024 * 1024; // 5MB
                    const allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];

                    if (file.size > maxSize) {
                        alert(`File ${file.name} is too large. Maximum size is 5MB.`);
                        this.value = '';
                        return;
                    }
                    if (!allowedTypes.includes(file.type)) {
                        alert(`File ${file.name} is not a supported image type.`);
                        this.value = '';
                        return;
                    }

                    const reader = new FileReader();
                    reader.onload = function(e) {
                        preview.src = e.target.result;
                    };
                    reader.readAsDataURL(file);
                }
            });
        }
    });

    // Handle delete profile picture button
    const deleteBtn = document.getElementById('delete-btn');
    const deleteForm = document.getElementById('delete-form');

    if (deleteBtn && deleteForm) {
        deleteBtn.addEventListener('click', function() {
            if (confirm('Are you sure you want to delete your profile picture?')) {
                deleteForm.submit();
            }
        });
    }
}

// Initialize on DOMContentLoaded, turbo:load, and turbo:render
function initWithDelay() {
    setTimeout(initializeProfilePicture, 0); // Ensure DOM is ready
}

document.addEventListener('DOMContentLoaded', initWithDelay);
document.addEventListener('turbo:load', initWithDelay);
document.addEventListener('turbo:render', initWithDelay);