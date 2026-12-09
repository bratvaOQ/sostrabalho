<script>
(() => {
    const firebaseConfig = {
        apiKey: @json(config('services.firebase.web_api_key')),
        authDomain: @json(config('services.firebase.auth_domain')),
        projectId: @json(config('services.firebase.project_id')),
        appId: @json(config('services.firebase.web_app_id'))
    };
    const scripts = [
        'https://www.gstatic.com/firebasejs/10.14.1/firebase-app-compat.js',
        'https://www.gstatic.com/firebasejs/10.14.1/firebase-auth-compat.js'
    ];
    function loadScript(src) {
        return new Promise((resolve, reject) => {
            if ([...document.scripts].some(script => script.src === src)) return resolve();
            const script = document.createElement('script');
            script.src = src;
            script.onload = resolve;
            script.onerror = reject;
            document.head.appendChild(script);
        });
    }
    async function clearFirebaseSession() {
        for (const src of scripts) await loadScript(src);
        if (!firebase.apps.length) firebase.initializeApp(firebaseConfig);
        await firebase.auth().signOut();
    }
    document.addEventListener('submit', event => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !/\/logout\/?$/.test(new URL(form.action).pathname)) return;
        if (form.dataset.firebaseLogoutPending === '1') return;
        event.preventDefault();
        form.dataset.firebaseLogoutPending = '1';
        clearFirebaseSession().catch(() => {}).finally(() => HTMLFormElement.prototype.submit.call(form));
    }, true);
})();
</script>
