    </main>
    <footer class="border-top bg-white py-3 text-center small text-body-secondary">
        &copy; <?= date('Y') ?> E-Varotra
    </footer>
    <script src="/js/bootstrap.bundle.min.js" nonce="<?= htmlspecialchars((string) Flight::get('csp_nonce')) ?>"></script>
    <script src="/js/formulaires.js" nonce="<?= htmlspecialchars((string) Flight::get('csp_nonce')) ?>"></script>
</body>
</html>
