/**
 * FindIt - Frontend Interactivity
 */

document.addEventListener('DOMContentLoaded', function () {
    // 0. User Profile Dropdown Menu (Click & Hover Bridge)
    const userMenuContainer = document.getElementById('user-menu-container');
    const userMenuBtn = document.getElementById('user-menu-btn');
    const userMenuDropdown = document.getElementById('user-menu-dropdown');
    const userMenuChevron = document.getElementById('user-menu-chevron');

    if (userMenuBtn && userMenuDropdown) {
        let hoverTimeout;

        const openMenu = () => {
            clearTimeout(hoverTimeout);
            userMenuDropdown.classList.remove('hidden');
            if (userMenuChevron) userMenuChevron.classList.add('rotate-180');
        };

        const closeMenu = (immediate = false) => {
            if (immediate) {
                userMenuDropdown.classList.add('hidden');
                if (userMenuChevron) userMenuChevron.classList.remove('rotate-180');
            } else {
                hoverTimeout = setTimeout(() => {
                    userMenuDropdown.classList.add('hidden');
                    if (userMenuChevron) userMenuChevron.classList.remove('rotate-180');
                }, 200); // 200ms grace period so moving cursor never drops
            }
        };

        // Click to toggle
        userMenuBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            if (userMenuDropdown.classList.contains('hidden')) {
                openMenu();
            } else {
                closeMenu(true);
            }
        });

        // Hover support with safety timeout
        userMenuContainer?.addEventListener('mouseenter', openMenu);
        userMenuContainer?.addEventListener('mouseleave', () => closeMenu(false));

        // Close when clicking outside
        document.addEventListener('click', function (e) {
            if (userMenuContainer && !userMenuContainer.contains(e.target)) {
                closeMenu(true);
            }
        });
    }

    // 1. Mobile Menu Toggle
    const mobileMenuBtn = document.getElementById('mobile-menu-btn');
    const mobileMenu = document.getElementById('mobile-menu');
    if (mobileMenuBtn && mobileMenu) {
        mobileMenuBtn.addEventListener('click', function () {
            mobileMenu.classList.toggle('hidden');
        });
    }

    // 2. Password Visibility Toggle
    const togglePasswordBtns = document.querySelectorAll('.toggle-password');
    togglePasswordBtns.forEach(btn => {
        btn.addEventListener('click', function () {
            const targetId = this.getAttribute('data-target');
            const targetInput = document.getElementById(targetId);
            if (targetInput) {
                const isPassword = targetInput.getAttribute('type') === 'password';
                targetInput.setAttribute('type', isPassword ? 'text' : 'password');
                const svg = this.querySelector('svg');
                if (svg) {
                    if (isPassword) {
                        // Eye slash icon
                        svg.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18" />';
                    } else {
                        // Eye icon
                        svg.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />';
                    }
                }
            }
        });
    });

    // 3. FAQ Accordion (Bantuan Page)
    const faqButtons = document.querySelectorAll('.faq-toggle');
    faqButtons.forEach(btn => {
        btn.addEventListener('click', function () {
            const content = this.nextElementSibling;
            const icon = this.querySelector('.faq-icon');
            const isExpanded = !content.classList.contains('hidden');

            // Close other accordions in same group if desired
            document.querySelectorAll('.faq-content').forEach(c => c.classList.add('hidden'));
            document.querySelectorAll('.faq-icon').forEach(i => i.classList.remove('rotate-180'));

            if (!isExpanded) {
                content.classList.remove('hidden');
                if (icon) icon.classList.add('rotate-180');
            }
        });
    });

    // 4. File Dropzone & Previews
    const dropzone = document.getElementById('dropzone');
    const fileInput = document.getElementById('file-input');
    const previewContainer = document.getElementById('preview-container');

    if (dropzone && fileInput) {
        ['dragenter', 'dragover'].forEach(eventName => {
            dropzone.addEventListener(eventName, (e) => {
                e.preventDefault();
                e.stopPropagation();
                dropzone.classList.add('dragover');
            }, false);
        });

        ['dragleave', 'drop'].forEach(eventName => {
            dropzone.addEventListener(eventName, (e) => {
                e.preventDefault();
                e.stopPropagation();
                dropzone.classList.remove('dragover');
            }, false);
        });

        dropzone.addEventListener('drop', (e) => {
            const dt = e.dataTransfer;
            const files = dt.files;
            handleFiles(files);
        });

        fileInput.addEventListener('change', function () {
            handleFiles(this.files);
        });

        function handleFiles(files) {
            if (!previewContainer) return;
            previewContainer.innerHTML = '';
            const maxFiles = 3;
            const count = Math.min(files.length, maxFiles);

            for (let i = 0; i < count; i++) {
                const file = files[i];
                if (!file.type.startsWith('image/')) continue;

                const reader = new FileReader();
                reader.onload = function (e) {
                    const div = document.createElement('div');
                    div.className = 'relative group w-24 h-24 rounded-lg overflow-hidden border border-slate-200 bg-slate-100 shadow-sm';
                    div.innerHTML = `
                        <img src="${e.target.result}" alt="Preview" class="w-full h-full object-cover">
                        <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 flex items-center justify-center transition">
                            <span class="text-white text-xs font-semibold px-1 text-center truncate">${file.name}</span>
                        </div>
                    `;
                    previewContainer.appendChild(div);
                };
                reader.readAsDataURL(file);
            }
        }
    }

    // 5. Toast Notification Auto-Dismiss
    const flashToast = document.getElementById('flash-toast');
    if (flashToast) {
        setTimeout(() => {
            flashToast.style.transition = 'all 0.5s ease';
            flashToast.style.opacity = '0';
            flashToast.style.transform = 'translateY(-10px)';
            setTimeout(() => flashToast.remove(), 500);
        }, 4500);
    }
});

// Modal helpers
function openModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        document.body.style.overflow = 'hidden';
    }
}

function closeModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        document.body.style.overflow = '';
    }
}

