<?php
declare(strict_types=1);

namespace app\utils;

final class Droits
{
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
