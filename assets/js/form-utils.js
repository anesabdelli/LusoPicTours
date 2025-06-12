function initializeFormUtils() {
    // Handle image deletion (used in edit.html.twig)
    document.querySelectorAll('.delete-image-btn').forEach(button => {
        button.addEventListener('click', function() {
            if (confirm('Are you sure you want to delete this image?')) {
                const imageId = this.getAttribute('data-image-id');
                const imageItem = this.closest('.image-item');
                const serviceId = this.closest('.details-card').getAttribute('data-service-id');

                fetch(`/pro/service/${serviceId}/delete-image/${imageId}`, {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            imageItem.remove();
                            if (document.querySelectorAll('.image-item').length === 0) {
                                document.querySelector('.existing-images').remove();
                            }
                        } else {
                            alert('Failed to delete image: ' + (data.error || 'Unknown error'));
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('An error occurred while trying to delete the image');
                    });
            }
        });
    });

    // Preview new images before upload (used in edit.html.twig and new.html.twig)
    const imageInput = document.querySelector('input[type="file"]');
    if (imageInput) {
        imageInput.addEventListener('change', function() {
            const files = Array.from(this.files);
            const maxSize = 5 * 1024 * 1024; // 5MB
            const allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];

            files.forEach(file => {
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
            });
        });
    }
}

// Initialize on both DOMContentLoaded and turbo:load
document.addEventListener('DOMContentLoaded', initializeFormUtils);
document.addEventListener('turbo:load', initializeFormUtils);