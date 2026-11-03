<?php

namespace App\Services;

/** Le marchand a arrêté la réponse en direct (bouton Stop) : la connexion est coupée, on s'arrête là. */
class LetouArrete extends \RuntimeException {}
