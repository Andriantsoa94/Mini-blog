// Les messages de succès se ferment seuls ; les erreurs restent jusqu'à la fermeture.
document.querySelectorAll('[data-auto-fermer]').forEach(function (el) {
    setTimeout(function () {
        if (el.isConnected && window.bootstrap) {
            window.bootstrap.Alert.getOrCreateInstance(el).close();
        }
    }, Number(el.dataset.autoFermer) || 5000);
});
