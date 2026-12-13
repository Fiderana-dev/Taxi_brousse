<?php

declare(strict_types=1);

namespace App\Features\Authentication\Model;

/**
 * Historical feature-module alias. The canonical user model lives in app/Model
 * so registration, profile and the niveau-3 security flows share one behavior.
 */
class Utilisateur extends \App\Model\Utilisateur
{
}
