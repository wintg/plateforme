<?php
/**
 * Publie une version de l'extension Tchin (sur le serveur, en root) :
 *   php publier.php /root/tchin-src/tchin
 *
 * 1. vérifie que le numéro de version est le même partout (en-tête, TCHIN_VERSION, Stable tag) ;
 * 2. construit l'archive (un dossier « tchin/ ») ;
 * 3. la signe : Ed25519 de « tchin|version|sha256 » avec la clé de /root/.tchin_extension_signature (jamais affichée),
 *    après avoir vérifié qu'elle correspond à la clé publique écrite dans class-tchin-maj.php ;
 * 4. écrit dans doc.wintg.group/telechargements/tchin/ : tchin-<version>.zip, tchin.zip, info.json ;
 *    et l'ancienne adresse telechargements/tchin-woocommerce.zip donne la nouvelle extension ;
 * 5. construit à part (dans /root, pas en ligne) la version pour wordpress.org : sans class-tchin-maj.php ni Update URI.
 */

if ( PHP_SAPI !== 'cli' ) {
	exit( 1 );
}
$src = isset( $argv[1] ) ? rtrim( $argv[1], '/' ) : '';
if ( ! is_file( $src . '/tchin.php' ) ) {
	fwrite( STDERR, "Dossier de l'extension introuvable.\n" );
	exit( 1 );
}
$sortie = '/home/admin/domains/wintg.group/doc_site/telechargements';
$base   = 'https://doc.wintg.group/telechargements/tchin/';

// 1. la version
$entete = file_get_contents( $src . '/tchin.php' );
$readme = file_get_contents( $src . '/readme.txt' );
// « Voir les détails » de nos mises à jour : en français (readme-fr.txt, à côté du dossier), le readme.txt de
// l'extension étant en anglais pour wordpress.org.
$details = is_file( dirname( $src ) . '/readme-fr.txt' ) ? file_get_contents( dirname( $src ) . '/readme-fr.txt' ) : $readme;
preg_match( '/^\s*\*\s*Version:\s*(\S+)/m', $entete, $a );
preg_match( "/define\( 'TCHIN_VERSION', '([^']+)' \)/", $entete, $b );
preg_match( '/^Stable tag:\s*(\S+)/m', $readme, $c );
$version = isset( $a[1] ) ? $a[1] : '';
if ( ! preg_match( '/^\d+\.\d+\.\d+$/', $version ) || $version !== ( isset( $b[1] ) ? $b[1] : '' ) || $version !== ( isset( $c[1] ) ? $c[1] : '' ) ) {
	fwrite( STDERR, "Versions différentes : en-tête {$version}, TCHIN_VERSION " . ( isset( $b[1] ) ? $b[1] : '?' ) . ', Stable tag ' . ( isset( $c[1] ) ? $c[1] : '?' ) . "\n" );
	exit( 1 );
}
$lire = static function ( $motif, $texte ) {
	return preg_match( $motif, $texte, $m ) ? trim( $m[1] ) : '';
};
$requires     = $lire( '/^\s*\*\s*Requires at least:\s*(\S+)/m', $entete );
$requires_php = $lire( '/^\s*\*\s*Requires PHP:\s*(\S+)/m', $entete );
$tested       = $lire( '/^Tested up to:\s*(\S+)/m', $readme );

// 2. l'archive
function archiver( $src, $zip, array $sauf = array(), $sans_update_uri = false ) {
	@unlink( $zip );
	$z = new ZipArchive();
	if ( true !== $z->open( $zip, ZipArchive::CREATE ) ) {
		fwrite( STDERR, "Archive impossible : {$zip}\n" );
		exit( 1 );
	}
	$fichiers = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $src, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::LEAVES_ONLY );
	$liste    = array();
	foreach ( $fichiers as $f ) {
		$rel = substr( $f->getPathname(), strlen( $src ) + 1 );
		if ( in_array( $rel, $sauf, true ) || preg_match( '#(^|/)\.#', $rel ) ) {
			continue;
		}
		$liste[] = $rel;
	}
	sort( $liste );
	foreach ( $liste as $rel ) {
		$contenu = file_get_contents( $src . '/' . $rel );
		if ( $sans_update_uri && 'tchin.php' === $rel ) {
			$contenu = preg_replace( '/^\s*\*\s*Update URI:.*\R/m', '', $contenu );
		}
		$z->addFromString( 'tchin/' . $rel, $contenu );
		$z->setMtimeName( 'tchin/' . $rel, 1700000000 );
	}
	$z->close();
	return count( $liste );
}
$tmp = '/root/tchin-publication';
@mkdir( $tmp, 0700, true );
$zip = $tmp . '/tchin-' . $version . '.zip';
$n   = archiver( $src, $zip );
$sha = hash_file( 'sha256', $zip );

// 3. la signature
$cle = base64_decode( trim( (string) file_get_contents( '/root/.tchin_extension_signature' ) ), true );
if ( false === $cle || SODIUM_CRYPTO_SIGN_SECRETKEYBYTES !== strlen( $cle ) ) {
	fwrite( STDERR, "Clé de signature illisible.\n" );
	exit( 1 );
}
$publique = $lire( "/const CLE_PUBLIQ = '([^']+)'/", file_get_contents( $src . '/includes/class-tchin-maj.php' ) );
if ( base64_encode( sodium_crypto_sign_publickey_from_secretkey( $cle ) ) !== $publique ) {
	fwrite( STDERR, "La clé de signature ne correspond pas à la clé publique de l'extension.\n" );
	exit( 1 );
}
$message   = 'tchin|' . $version . '|' . $sha;
$signature = sodium_crypto_sign_detached( $message, $cle );
sodium_memzero( $cle );
if ( ! sodium_crypto_sign_verify_detached( $signature, $message, base64_decode( $publique ) ) ) {
	fwrite( STDERR, "Signature fausse.\n" );
	exit( 1 );
}

// Les sections de « Voir les détails » : tirées du readme.
function section( $readme, $titre ) {
	if ( ! preg_match( '/^== ' . preg_quote( $titre, '/' ) . ' ==\R(.*?)(?=^== |\z)/ms', $readme, $m ) ) {
		return '';
	}
	$html = '';
	$liste = false;
	foreach ( preg_split( '/\R/', trim( $m[1] ) ) as $ligne ) {
		$ligne = trim( $ligne );
		$t     = htmlspecialchars( $ligne, ENT_QUOTES, 'UTF-8' );
		$t     = preg_replace( '/\*\*(.+?)\*\*/', '<strong>$1</strong>', $t );
		$t     = preg_replace( '/`(.+?)`/', '<code>$1</code>', $t );
		$t     = preg_replace( '#(https://[^\s<)]+)#', '<a href="$1">$1</a>', $t );
		$puce  = preg_match( '/^(\*|\d+\.)\s+/', $ligne );
		if ( $liste && ! $puce ) {
			$html .= '</ul>';
			$liste = false;
		}
		if ( '' === $ligne ) {
			continue;
		}
		if ( preg_match( '/^= (.+) =$/', $ligne, $h ) ) {
			$html .= '<h4>' . htmlspecialchars( $h[1], ENT_QUOTES, 'UTF-8' ) . '</h4>';
		} elseif ( $puce ) {
			if ( ! $liste ) {
				$html .= '<ul>';
				$liste = true;
			}
			$html .= '<li>' . preg_replace( '/^(\*|\d+\.)\s+/', '', $t ) . '</li>';
		} else {
			$html .= '<p>' . $t . '</p>';
		}
	}
	return $html . ( $liste ? '</ul>' : '' );
}

$info = array(
	'name'         => 'Tchin',
	'slug'         => 'tchin',
	'version'      => $version,
	'package'      => $base . 'tchin-' . $version . '.zip',
	'sha256'       => $sha,
	'signature'    => base64_encode( $signature ),
	'requires'     => $requires,
	'requires_php' => $requires_php,
	'tested'       => $tested,
	'date'         => gmdate( 'Y-m-d H:i:s' ),
	'sections'     => array(
		'description'  => section( $details, 'Description' ) . section( $details, 'Services externes' ),
		'installation' => section( $details, 'Installation' ),
		'changelog'    => section( $details, 'Changelog' ),
	),
);

// 4. en ligne
$dossier = $sortie . '/tchin';
@mkdir( $dossier, 0755, true );
copy( $zip, $dossier . '/tchin-' . $version . '.zip' );
copy( $zip, $dossier . '/tchin.zip' );
copy( $zip, $sortie . '/tchin-woocommerce.zip' );
file_put_contents( $dossier . '/info.json.tmp', json_encode( $info, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "\n" );
rename( $dossier . '/info.json.tmp', $dossier . '/info.json' ); // en dernier : l'archive est en ligne avant d'être annoncée
foreach ( array( $dossier, $dossier . '/tchin-' . $version . '.zip', $dossier . '/tchin.zip', $dossier . '/info.json', $sortie . '/tchin-woocommerce.zip' ) as $f ) {
	chown( $f, 'admin' );
	chgrp( $f, 'admin' );
	chmod( $f, is_dir( $f ) ? 0755 : 0644 );
}

// 5. la version pour wordpress.org (pas en ligne)
$org = $tmp . '/tchin-wordpress-org-' . $version . '.zip';
archiver( $src, $org, array( 'includes/class-tchin-maj.php' ), true );

echo "Tchin {$version} publiée : {$n} fichiers, sha256 {$sha}\n";
echo "  {$base}info.json\n  {$base}tchin-{$version}.zip\n  wordpress.org : {$org}\n";
