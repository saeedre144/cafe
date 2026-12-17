<?php
$src=imagecreatefrompng('storage/menu.png');
for($i=0;$i<16;$i++){
 $tile=imagecrop($src,['x'=>round($i%4*imagesx($src)/4)+3,'y'=>round(intdiv($i,4)*imagesy($src)/4)+3,'width'=>306,'height'=>306]);
 imagewebp($tile,"public/media/$i.webp",85);
}
imagewebp(imagecreatefrompng('storage/hero.png'),'resources/images/shiraz.webp',85);
$icon=imagecreatetruecolor(512,512);
$green=imagecolorallocate($icon,12,64,55);$gold=imagecolorallocate($icon,247,215,157);
imagefill($icon,0,0,$green);imagesetthickness($icon,15);
foreach([0,46] as $s){
 imageline($icon,106+$s,410,106+$s,220,$gold);
 imageline($icon,406-$s,410,406-$s,220,$gold);
 for($i=0;$i<=150-$s;$i++){
 $y=220-(135-$s)*sqrt($i/(150-$s));
 imagefilledellipse($icon,106+$s+$i,$y,15,15,$gold);
 imagefilledellipse($icon,406-$s-$i,$y,15,15,$gold);
 }
}
imagefilledpolygon($icon,[256,200,270,249,307,265,270,279,256,330,242,279,205,265,242,249],$gold);
foreach([192,512] as $size)imagepng(imagescale($icon,$size),"public/media/icon-$size.png");

