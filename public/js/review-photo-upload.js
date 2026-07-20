/**
 * Review Photo Upload Handler
 * Handles drag-and-drop and file selection for review photos
 */

class ReviewPhotoUploader {
    constructor(options = {}) {
        this.maxFiles = options.maxFiles || 5;
        this.maxFileSize = options.maxFileSize || 5 * 1024 * 1024; // 5MB
        this.allowedTypes = options.allowedTypes || ['image/jpeg', 'image/png', 'image/jpg', 'image/gif'];
        this.onFileSelect = options.onFileSelect || (() => {});
        this.onFileRemove = options.onFileRemove || (() => {});
        this.onError = options.onError || (() => {});
        
        this.files = [];
        this.init();
    }

    init() {
        // Find drop zones
        this.dropZones = document.querySelectorAll('[data-photo-upload-dropzone]');
        
        this.dropZones.forEach(zone => {
            this.setupDropZone(zone);
        });

        // Find file inputs
        this.fileInputs = document.querySelectorAll('[data-photo-upload-input]');
        
        this.fileInputs.forEach(input => {
            this.setupFileInput(input);
        });
    }

    setupDropZone(dropZone) {
        const input = dropZone.querySelector('input[type="file"]');
        
        // Prevent default drag behaviors
        ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
            dropZone.addEventListener(eventName, (e) => {
                e.preventDefault();
                e.stopPropagation();
            });
        });

        // Highlight drop zone
        ['dragenter', 'dragover'].forEach(eventName => {
            dropZone.addEventListener(eventName, () => {
                dropZone.classList.add('border-blue-500', 'bg-blue-50');
            });
        });

        ['dragleave', 'drop'].forEach(eventName => {
            dropZone.addEventListener(eventName, () => {
                dropZone.classList.remove('border-blue-500', 'bg-blue-50');
            });
        });

        // Handle dropped files
        dropZone.addEventListener('drop', (e) => {
            const droppedFiles = e.dataTransfer.files;
            this.handleFiles(droppedFiles, input);
        });

        // Click to upload
        dropZone.addEventListener('click', () => {
            input.click();
        });
    }

    setupFileInput(input) {
        input.addEventListener('change', (e) => {
            this.handleFiles(e.target.files, input);
        });
    }

    handleFiles(fileList, input) {
        const newFiles = Array.from(fileList);
        
        // Check if adding files would exceed max
        if (this.files.length + newFiles.length > this.maxFiles) {
            this.onError(`Maximum ${this.maxFiles} photos allowed`);
            return;
        }

        // Validate each file
        const validFiles = newFiles.filter(file => {
            if (!this.allowedTypes.includes(file.type)) {
                this.onError(`Invalid file type: ${file.name}`);
                return false;
            }

            if (file.size > this.maxFileSize) {
                this.onError(`File too large: ${file.name} (max 5MB)`);
                return false;
            }

            return true;
        });

        // Add valid files
        validFiles.forEach(file => {
            this.files.push(file);
        });

        // Update input
        const dataTransfer = new DataTransfer();
        this.files.forEach(file => dataTransfer.items.add(file));
        input.files = dataTransfer.files;

        // Notify callback
        this.onFileSelect(this.files);
    }

    removeFile(index) {
        const removedFile = this.files[index];
        this.files.splice(index, 1);
        
        // Update all file inputs
        this.fileInputs.forEach(input => {
            const dataTransfer = new DataTransfer();
            this.files.forEach(file => dataTransfer.items.add(file));
            input.files = dataTransfer.files;
        });

        this.onFileRemove(removedFile, index);
    }

    getFiles() {
        return this.files;
    }

    clearFiles() {
        this.files = [];
        this.fileInputs.forEach(input => {
            input.value = '';
        });
    }
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', () => {
    // Auto-initialize if Livewire component is present
    if (document.querySelector('[data-photo-upload-dropzone]')) {
        window.reviewPhotoUploader = new ReviewPhotoUploader({
            maxFiles: 5,
            maxFileSize: 5 * 1024 * 1024,
            allowedTypes: ['image/jpeg', 'image/png', 'image/jpg', 'image/gif'],
            onFileSelect: (files) => {
                // Dispatch custom event for Livewire
                window.dispatchEvent(new CustomEvent('review-photos-selected', { detail: files }));
            },
            onFileRemove: (file, index) => {
                window.dispatchEvent(new CustomEvent('review-photo-removed', { detail: { file, index } }));
            },
            onError: (message) => {
                alert(message);
            }
        });
    }
});

// Livewire integration
if (typeof Livewire !== 'undefined') {
    Livewire.on('photo-uploaded', (data) => {
        console.log('Photo uploaded:', data);
    });

    Livewire.on('photo-upload-error', (error) => {
        console.error('Photo upload error:', error);
        alert(error);
    });
}
