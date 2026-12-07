<?php
declare(strict_types=1);

namespace app\utils;

final class ImageUpload
{
	public const TAILLE_MAX = 2 * 1024 * 1024;

	public const TYPES = [
		'image/jpeg' => 'jpg',
		'image/png'  => 'png',
		'image/webp' => 'webp',
	];

	public const DOSSIER = 'uploads';

	public static function enregistrer(?array $fichier): array
	{
		$erreur = $fichier['error'] ?? UPLOAD_ERR_NO_FILE;
		if ($erreur === UPLOAD_ERR_NO_FILE) {
			return [null, "Choisissez une image."];
		}
		if ($erreur === UPLOAD_ERR_INI_SIZE || $erreur === UPLOAD_ERR_FORM_SIZE
			|| (int) ($fichier['size'] ?? 0) > self::TAILLE_MAX) {
			return [null, "L'image ne doit pas dépasser 2 Mo."];
		}
		if ($erreur !== UPLOAD_ERR_OK || !is_uploaded_file((string) $fichier['tmp_name'])) {
			return [null, "L'envoi de l'image a échoué, réessayez."];
		}

		$type = (new \finfo(FILEINFO_MIME_TYPE))->file($fichier['tmp_name']);
		if (!isset(self::TYPES[$type]) || @getimagesize($fichier['tmp_name']) === false) {
			return [null, "Format d'image non accepté (JPEG, PNG ou WebP uniquement)."];
		}

		$dossier = self::dossierPublic();
		if (!is_dir($dossier) && !mkdir($dossier, 0755, true) && !is_dir($dossier)) {
			error_log("ImageUpload : impossible de créer $dossier");
			return [null, "L'envoi de l'image a échoué, réessayez."];
		}

		$nom = bin2hex(random_bytes(16)) . '.' . self::TYPES[$type];
		if (!move_uploaded_file($fichier['tmp_name'], $dossier . DIRECTORY_SEPARATOR . $nom)) {
			error_log("ImageUpload : impossible de déplacer le fichier vers $dossier");
			return [null, "L'envoi de l'image a échoué, réessayez."];
		}

		return [self::DOSSIER . '/' . $nom, null];
	}

	public static function supprimer(?string $chemin): void
	{
		if ($chemin === null || !preg_match('#^' . self::DOSSIER . '/[0-9a-f]{32}\.(jpg|png|webp)$#', $chemin)) {
			return;
		}
		$fichier = self::dossierPublic() . DIRECTORY_SEPARATOR . basename($chemin);
		if (is_file($fichier)) {
			unlink($fichier);
		}
	}

	private static function dossierPublic(): string
	{
		return dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . self::DOSSIER;
	}
}
