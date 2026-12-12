<?php

/**
 * @file
 * One-off check: user_picture required + upload dir writability.
 */

use Drupal\Core\DrupalKernel;
use Drupal\Core\File\FileSystemInterface;
use Drupal\field\Entity\FieldConfig;
use Symfony\Component\HttpFoundation\Request;

$autoloader = require_once __DIR__ . '/autoload.php';
$kernel = DrupalKernel::createFromRequest(Request::createFromGlobals(), $autoloader, 'prod');
$kernel->boot();
$kernel->preHandle(Request::createFromGlobals());

$fc = FieldConfig::load('user.user.user_picture');
echo 'required=' . ($fc && $fc->isRequired() ? 'true' : 'false') . PHP_EOL;

$fs = \Drupal::service('file_system');
$dest = 'public://pictures/' . date('Y') . '-' . date('m');
$ok = $fs->prepareDirectory($dest, FileSystemInterface::CREATE_DIRECTORY);
echo 'prepare=' . ($ok ? 'ok' : 'FAIL') . PHP_EOL;
$real = $fs->realpath($dest);
echo 'realpath=' . var_export($real, TRUE) . PHP_EOL;
echo 'writable=' . ($real && is_writable($real) ? 'yes' : 'no') . PHP_EOL;
