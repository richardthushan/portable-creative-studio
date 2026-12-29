import './bootstrap';

document.querySelectorAll('[data-admin-nav-toggle]').forEach((toggle) => {
    const sidebar = document.querySelector('#admin-sidebar');
    if (!sidebar) return;
    toggle.addEventListener('click', () => {
        const expanded = toggle.getAttribute('aria-expanded') === 'true';
        document.querySelectorAll('[data-admin-nav-toggle]').forEach((button) => button.setAttribute('aria-expanded', String(!expanded)));
        sidebar.classList.toggle('is-open', !expanded);
    });
});

const menuToggle = document.querySelector('[data-menu-toggle]');
const navigation = document.querySelector('[data-navigation]');

if (menuToggle && navigation) {
    const closeNavigation = () => {
        menuToggle.setAttribute('aria-expanded', 'false');
        menuToggle.setAttribute('aria-label', 'Open navigation');
        navigation.classList.remove('is-open');
    };

    menuToggle.addEventListener('click', () => {
        const isOpen = menuToggle.getAttribute('aria-expanded') === 'true';
        menuToggle.setAttribute('aria-expanded', String(!isOpen));
        menuToggle.setAttribute('aria-label', isOpen ? 'Open navigation' : 'Close navigation');
        navigation.classList.toggle('is-open', !isOpen);
    });

    navigation.addEventListener('click', (event) => {
        if (event.target.closest('a')) {
            closeNavigation();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && menuToggle.getAttribute('aria-expanded') === 'true') {
            closeNavigation();
            menuToggle.focus();
        }
    });
}

const authPage = document.querySelector('[data-auth-page]');
const authForm = document.querySelector('[data-auth-form]');

if (authPage && authForm) {
    const fields = [...authForm.querySelectorAll('[data-auth-field]')];
    const feedback = authPage.querySelector('[data-auth-feedback]');
    const submitButton = authForm.querySelector('[data-auth-submit]');
    const authTitle = authPage.querySelector('[data-auth-title]');
    const authEyebrow = authPage.querySelector('[data-auth-eyebrow]');
    const googleButton = authPage.querySelector('[data-google-login]');
    const modeButtons = [...authPage.querySelectorAll('[data-auth-mode]')];
    let mode = authPage.dataset.mode || 'login';

    const fieldModes = {
        login: ['email', 'password'],
        register: ['name', 'email', 'phone', 'address', 'password', 'password_confirmation'],
        forgot: ['email'],
        reset: ['email', 'password', 'password_confirmation'],
    };
    const titles = { login: 'Login', register: 'Create your account', forgot: 'Reset your password', reset: 'Choose a new password' };
    const buttonLabels = { login: 'Login', register: 'Create Account', forgot: 'Send Reset Link', reset: 'Reset Password' };

    function setMode(nextMode) {
        mode = nextMode;
        authTitle.textContent = titles[mode];
        authEyebrow.textContent = mode === 'register' ? 'NEW CUSTOMER' : mode === 'forgot' || mode === 'reset' ? 'ACCOUNT RECOVERY' : 'CUSTOMER ACCESS';
        submitButton.textContent = buttonLabels[mode];
        fields.forEach((label) => {
            const visible = fieldModes[mode].includes(label.dataset.authField);
            label.hidden = !visible;
            const input = label.querySelector('input, textarea');
            input.required = visible;
        });
        const confirm = authForm.elements.password_confirmation;
        confirm.autocomplete = mode === 'reset' || mode === 'register' ? 'new-password' : 'off';
        authForm.elements.password.autocomplete = mode === 'login' ? 'current-password' : 'new-password';
        if (googleButton) googleButton.hidden = mode !== 'login';
        modeButtons.forEach((button) => {
            button.hidden = button.dataset.authMode === mode ||
                (mode === 'register' && button.dataset.authMode === 'forgot') ||
                ((mode === 'forgot' || mode === 'reset') && button.dataset.authMode !== 'login');
        });
        feedback.hidden = true;
    }

    function showFeedback(message, isError = false) {
        feedback.textContent = message;
        feedback.hidden = false;
        feedback.classList.toggle('is-error', isError);
        feedback.classList.toggle('is-success', !isError);
    }

    async function sendJson(url, payload, headers = {}) {
        const response = await fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json', ...headers },
            body: JSON.stringify(payload),
        });
        const result = await response.json().catch(() => ({}));
        if (!response.ok) {
            const validation = result.errors ? Object.values(result.errors).flat()[0] : null;
            throw new Error(validation || result.message || 'The request could not be completed. Please try again.');
        }
        return result;
    }

    function nextLocation() {
        if (authPage.dataset.next === 'booking') {
            const query = new URLSearchParams();
            if (authPage.dataset.service) query.set('service', authPage.dataset.service);
            return `/booking${query.size ? `?${query}` : ''}`;
        }
        if (authPage.dataset.next === 'ai-services') return '/ai-services';
        return '/dashboard';
    }

    modeButtons.forEach((button) => button.addEventListener('click', () => setMode(button.dataset.authMode)));
    setMode(mode);

    authForm.addEventListener('submit', async (event) => {
        if (mode === 'login') return;

        event.preventDefault();
        submitButton.disabled = true;
        feedback.hidden = true;

        const payload = Object.fromEntries(new FormData(authForm).entries());
        const endpoint = {
            login: authForm.dataset.loginUrl,
            register: authForm.dataset.registerUrl,
            forgot: authForm.dataset.forgotUrl,
            reset: authForm.dataset.resetUrl,
        }[mode];

        try {
            const result = await sendJson(endpoint, payload);
            if (mode === 'login' || mode === 'register') {
                const token = result.data?.token;
                if (!token) throw new Error('The account service did not return a sign-in token.');
                localStorage.setItem('customer_token', token);
                localStorage.setItem('customer_user', JSON.stringify(result.data.user));
                try {
                    await sendJson(authForm.dataset.sessionUrl, {}, {
                        Authorization: `Bearer ${token}`,
                        'X-CSRF-TOKEN': authForm.dataset.csrf,
                    });
                } catch (error) {
                    localStorage.removeItem('customer_token');
                    localStorage.removeItem('customer_user');
                    throw error;
                }
                window.location.assign(nextLocation());
                return;
            }

            showFeedback(result.message || 'Request completed.');
            if (mode === 'reset') setMode('login');
        } catch (error) {
            showFeedback(error.message, true);
        } finally {
            submitButton.disabled = false;
        }
    });

    if (googleButton) {
        googleButton.addEventListener('click', () => {
            googleButton.disabled = true;
            window.location.assign(googleButton.dataset.url);
        });
    }
}

document.querySelectorAll('form[action$="/customer/logout"]').forEach((form) => {
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const token = localStorage.getItem('customer_token');
        if (token) {
            await fetch('/api/auth/logout', {
                method: 'POST',
                headers: { Accept: 'application/json', Authorization: `Bearer ${token}` },
            }).catch(() => {});
        }
        localStorage.removeItem('customer_token');
        localStorage.removeItem('customer_user');
        form.submit();
    });
});

const portaWorkspace = document.querySelector('[data-porta-workspace]');

if (portaWorkspace) {
    const portaForm = portaWorkspace.querySelector('[data-porta-form]');
    const fileInput = portaWorkspace.querySelector('[data-porta-file]');
    const preview = portaWorkspace.querySelector('[data-porta-preview]');
    const previewImage = portaWorkspace.querySelector('[data-porta-preview-image]');
    const uploadTitle = portaWorkspace.querySelector('[data-porta-upload-title]');
    const uploadHint = portaWorkspace.querySelector('[data-porta-upload-hint]');
    const maxUploadMegabytes = Number(fileInput.dataset.portaMaxSizeMb || 20);
    const prompt = portaWorkspace.querySelector('[data-porta-prompt]');
    const instructionInput = portaWorkspace.querySelector('[data-porta-instructions]');
    const studioInput = portaWorkspace.querySelector('[data-porta-studio-input]');
    const count = portaWorkspace.querySelector('[data-porta-count]');
    const studioButtons = [...portaWorkspace.querySelectorAll('[data-porta-studio]')];
    let activeStudio = studioInput.value || 'photo';
    let previewUrl = null;
    const optionGroups = [...portaWorkspace.querySelectorAll('[data-porta-options]')];
    const posterGuidance = portaWorkspace.querySelector('[data-porta-poster-guidance]');

    const updatePromptCount = () => {
        count.textContent = `${prompt.value.length} / 4600`;
    };

    const showSelectedFile = () => {
        const file = fileInput.files?.[0];
        if (!file) return;

        if (!file.type.startsWith('image/')) {
            fileInput.value = '';
            uploadTitle.textContent = 'Choose an image to preview';
            uploadHint.textContent = 'Please choose a JPG, PNG or WebP image.';
            return;
        }

        if (file.size > maxUploadMegabytes * 1024 * 1024) {
            fileInput.value = '';
            uploadTitle.textContent = 'Choose an image to preview';
            uploadHint.textContent = `This image is over the ${maxUploadMegabytes} MB upload limit.`;
            return;
        }

        if (previewUrl) URL.revokeObjectURL(previewUrl);
        previewUrl = URL.createObjectURL(file);
        previewImage.src = previewUrl;
        preview.hidden = false;
        uploadTitle.textContent = file.name;
        uploadHint.textContent = `${(file.size / (1024 * 1024)).toFixed(1)} MB - local preview only`;
    };

    fileInput.addEventListener('change', showSelectedFile);
    prompt.addEventListener('input', updatePromptCount);
    updatePromptCount();

    portaWorkspace.querySelector('[data-porta-remove]').addEventListener('click', () => {
        fileInput.value = '';
        preview.hidden = true;
        previewImage.removeAttribute('src');
        uploadTitle.textContent = 'Choose an image to preview';
        uploadHint.textContent = `JPG, PNG or WebP - up to ${maxUploadMegabytes} MB`;
        if (previewUrl) URL.revokeObjectURL(previewUrl);
        previewUrl = null;
    });

    const setStudio = (studio) => {
        activeStudio = studio;
        studioInput.value = activeStudio;
        studioButtons.forEach((option) => {
            const selected = option.dataset.portaStudio === activeStudio;
            option.classList.toggle('is-selected', selected);
            option.setAttribute('aria-pressed', String(selected));
        });
        optionGroups.forEach((group) => {
            group.hidden = group.dataset.portaOptionsStudio !== activeStudio;
        });
        if (posterGuidance) posterGuidance.hidden = activeStudio !== 'poster';
    };

    studioButtons.forEach((button) => button.addEventListener('click', () => setStudio(button.dataset.portaStudio)));
    setStudio(activeStudio);

    portaForm.addEventListener('submit', (event) => {
        const instruction = prompt.value.trim();
        if (instruction.length < 10) {
            event.preventDefault();
            prompt.focus();
            return;
        }

        instructionInput.value = instruction;
    });

    portaWorkspace.querySelectorAll('[data-porta-edit-toggle]').forEach((toggle) => {
        toggle.addEventListener('click', () => {
            const form = toggle.parentElement.querySelector('[data-porta-edit-form]');
            const isExpanded = toggle.getAttribute('aria-expanded') === 'true';
            toggle.setAttribute('aria-expanded', String(!isExpanded));
            toggle.textContent = isExpanded ? 'Edit your instruction' : 'Close editor';
            form.hidden = isExpanded;
            if (!isExpanded) form.querySelector('textarea')?.focus();
        });
    });

    portaWorkspace.querySelectorAll('[data-porta-edit-cancel]').forEach((button) => {
        button.addEventListener('click', () => {
            const form = button.closest('[data-porta-edit-form]');
            form.hidden = true;
            const toggle = form.parentElement.querySelector('[data-porta-edit-toggle]');
            toggle?.setAttribute('aria-expanded', 'false');
            if (toggle) toggle.textContent = 'Edit your instruction';
            toggle?.focus();
        });
    });

    portaWorkspace.querySelectorAll('[data-porta-message-form]').forEach((form) => {
        form.addEventListener('submit', () => {
            const button = form.querySelector('[data-porta-message-submit]');
            button.disabled = true;
            button.setAttribute('aria-busy', 'true');
            button.textContent = 'Saving...';
        });
    });
}
