<?php
declare(strict_types=1);

namespace app\utils;

/**
 * Règles de droits par action, au même endroit pour le serveur ET l'affichage.
 */
final class Droits
{
	/**
	 * Modifier / supprimer un produit : son propriétaire ou un administrateur.
	 * @param array<string,mixed>|null $user
	 * @param array<string,mixed>      $product
	 */
	public static function peutModifierProduit(?array $user, array $product): bool
	{
		if ($user === null) {
			return false;
		}
		if (Role::estAdmin($user)) {
			return true;
		}
		return $product['idUser'] !== null && (int) $product['idUser'] === (int) $user['id'];
	}
}
