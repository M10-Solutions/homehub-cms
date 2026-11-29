<?php
/* Copyright (C) 2026 M10-Solutions
 * SPDX-License-Identifier: GPL-3.0-or-later */
declare(strict_types=1);
spl_autoload_register(static function(string $class): void { if (str_starts_with($class,'HomeHub\\')) require __DIR__.'/../src/lib/'.substr($class,8).'.php'; });
if (is_file(__DIR__.'/../vendor/autoload.php')) require __DIR__.'/../vendor/autoload.php';
$root = sys_get_temp_dir().'/hh-stat-'.bin2hex(random_bytes(8));
foreach (['content','config','upload/sub','trash'] as $dir) mkdir($root.'/'.$dir,0755,true);
try {
    file_put_contents($root.'/content/plain.md','Plain page');
    file_put_contents($root.'/upload/sub/a.txt','hello world');
    $auth = new HomeHub\JSONAuthenticator($root.'/config');
    $media = new HomeHub\MediaLibrary($root.'/upload');
    $read = fn($role) => HomeHub\AdminStatistics::collect($role,$root.'/content',$root.'/config',$media,$auth);
    foreach ([null,'reader','editor'] as $role) if ($read($role)!==[]) throw new RuntimeException('Statistics leaked');
    $cards = $read('admin');
    if (array_column($cards,'count') !== [1,1,0,0,0]) throw new RuntimeException('Incorrect counts: '.json_encode($cards));
    if ($cards[1]['detail'] !== '1 Ordner') throw new RuntimeException('Root counted');
    if (class_exists(Symfony\Component\Yaml\Yaml::class)) {
        file_put_contents($root.'/content/draft.md',"---\npublished: false\n---\nDraft");
        $cards = $read('admin');
        if ($cards[0]['count']!==2 || $cards[0]['detail']!=='1 publiziert · 1 Entwürfe') throw new RuntimeException('Draft count');
    } else echo "YAML draft integration not tested (dependency missing)\n";
    $auth->registerUser('testadmin','long-password-123','admin',true);
    $auth->registerUser('testreader','long-password-123','reader',false);
    $id = str_repeat('a',32); mkdir($root.'/trash/'.$id);
    file_put_contents($root.'/trash/'.$id.'/metadata.json',json_encode(['date'=>'2026-11-29','pages'=>['a','b']]));
    $cards = $read('admin');
    if ($cards[2]['count']!==2 || $cards[2]['detail']!=='1 aktiv · 1 inaktiv' || $cards[4]['count']!==1 || $cards[4]['detail']!=='2 enthaltene Seiten') throw new RuntimeException('User/trash count');
    echo "Admin statistics OK\n";
} finally {
    foreach(new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::CHILD_FIRST) as $e) { if($e->isDir()) rmdir($e->getPathname()); else unlink($e->getPathname()); } rmdir($root);
}
