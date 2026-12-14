var notificationsActives = document.body.dataset.notifications !== '0';

document.querySelectorAll('.notif-succes').forEach(function (el) {
    if (!notificationsActives) {
        var zone = el.closest('.notif-zone');
        el.remove();
        if (zone && zone.children.length === 0) {
            zone.remove();
        }
    }
});

// Les messages de succès se ferment seuls ; les erreurs restent jusqu'à la fermeture.
document.querySelectorAll('[data-auto-fermer]').forEach(function (el) {
    setTimeout(function () {
        if (el.isConnected && window.bootstrap) {
            window.bootstrap.Alert.getOrCreateInstance(el).close();
        }
    }, Number(el.dataset.autoFermer) || 5000);
});
