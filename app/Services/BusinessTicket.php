<?php
final class BusinessTicket {
 private static function mul(int $a,int $b): int {$v=0;while($b){if($b&1)$v^=$a;$b>>=1;$a<<=1;if($a&256)$a^=285;}return $v;}
 public static function matrix(string $text): array {
  $j=json_decode(file_get_contents(__DIR__.'/business_qr.json'),true);$bits='0100'.str_pad(decbin(strlen($text)),8,'0',STR_PAD_LEFT);foreach(str_split($text) as $c)$bits.=str_pad(decbin(ord($c)),8,'0',STR_PAD_LEFT);$bits.='0000';while(strlen($bits)%8)$bits.='0';$data=array_map('bindec',str_split($bits,8));$pad=0;while(count($data)<19)$data[]=$pad++%2?17:236;$work=array_merge($data,array_fill(0,7,0));for($i=0;$i<19;$i++){ $x=$work[$i];foreach($j['poly'] as $k=>$p)$work[$i+$k]^=self::mul($x,$p); }$all=array_merge($data,array_slice($work,19));$m=$j['base'];foreach($j['pos'] as $i=>[$r,$c])$m[$r][$c]=(($all[intdiv($i,8)]>>(7-$i%8))&1)^(($r+$c)%2===0?1:0);return $m;
 }
 public static function pdf(array $r): string {
  $ref='CU-'.$r['id']; $m=self::matrix($ref); $content='';
  $rect=function($x,$y,$w,$h,$color) use (&$content){$content.="$color rg $x $y $w $h re f\n";};
  $text=function($x,$y,$size,$value,$bold=false,$color='0.08 0.18 0.30') use (&$content){
   $value=iconv('UTF-8','Windows-1252//TRANSLIT//IGNORE',(string)$value);
   $value=str_replace(['\\','(',')',"\r","\n"],['\\\\','\\(','\\)',' ',' '],$value);
   $font=$bold?'F2':'F1'; $content.="$color rg BT /$font $size Tf $x $y Td ($value) Tj ET\n";
  };
  $rect(0,0,595,842,'0.94 0.96 0.98');
  $rect(45,75,505,692,'1 1 1');
  $rect(45,650,505,117,'0.05 0.20 0.36');
  $rect(45,650,505,5,'0.02 0.67 0.76');
  $text(72,722,27,'CityUp',true,'1 1 1');
  $text(72,687,15,'Booking confirmation',false,'0.86 0.93 0.98');
  $rect(405,709,118,28,'0.10 0.36 0.43');
  $text(418,719,10,'CONFIRMED',true,'1 1 1');
  $name=(string)$r['name']; $nameLines=explode("\n",wordwrap($name,38,"\n",true));
  foreach(array_slice($nameLines,0,2) as $i=>$line) $text(72,612-$i*26,22,$line,true);
  $text(72,548,10,'BOOKING REFERENCE',true,'0.34 0.42 0.51');
  $text(72,524,18,$ref,true);
  $rect(72,505,450,1,'0.85 0.89 0.92');
  $stamp=strtotime($r['slot']);
  $text(72,478,10,'DATE',true,'0.34 0.42 0.51');
  $text(72,454,17,$stamp!==false?date('d M Y',$stamp):$r['slot'],true);
  $text(320,478,10,'TIME',true,'0.34 0.42 0.51');
  $text(320,454,17,$stamp!==false?date('H:i',$stamp):'-',true);
  $text(72,416,10,'SEATS',true,'0.34 0.42 0.51');
  $text(72,392,17,$r['seats'],true);
  $text(320,416,10,'DISCOUNT',true,'0.34 0.42 0.51');
  $text(320,392,17,$r['discount'].'%',true);
  $content.="0.68 0.75 0.81 RG [4 4] 0 d 72 365 m 523 365 l S [] 0 d\n";
  if(($r['total_millimes']??null)!==null){$ap=(int)($r['adult_price']??15000);$cp=(int)($r['child_price']??10000);$subtotal=$ap*(int)$r['adult_count']+$cp*(int)$r['child_count'];$saving=$subtotal-(int)$r['total_millimes'];$money=fn(int $m)=>number_format($m/1000,3,'.','').' DT';$text(72,345,11,($r['reservation_type']??'ticket')==='ticket'?$r['adult_count'].' adult(s) x '.$money($ap).' / '.$r['child_count'].' child(ren) x '.$money($cp):$r['seats'].' guest(s) | '.($r['reservation_type']==='table'?'Free table reservation':$money($ap).' per guest'));$text(72,327,10,'Subtotal: '.$money($subtotal).' | Savings: '.$money($saving));$text(72,308,15,'Total: '.$money((int)$r['total_millimes']),true);}else{$text(72,343,14,'Legacy booking',true);$text(72,322,11,'Price not recorded for this booking.');}
  $text(72,281,11,'Keep this ticket for your visit.');
  $text(72,263,11,'Present your booking reference');
  $text(72,245,11,'or QR code on arrival.');
  $text(72,218,12,$ref,true);
  $rect(351,178,168,168,'1 1 1');
  $content.="0.08 0.12 0.18 rg\n";
  foreach($m as $y=>$row)foreach($row as $x=>$v)if($v)$content.=(372+$x*6).' '.(199+(20-$y)*6)." 6 6 re f\n";
  $text(391,158,10,'Booking QR code',false,'0.34 0.42 0.51');
  $rect(72,132,450,1,'0.85 0.89 0.92');
  $text(72,103,11,'Thank you for choosing CityUp.',false,'0.34 0.42 0.51');
  $objects=['<< /Type /Catalog /Pages 2 0 R >>','<< /Type /Pages /Kids [3 0 R] /Count 1 >>','<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R /F2 6 0 R >> >> /Contents 5 0 R >>','<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>','<< /Length '.strlen($content)." >>\nstream\n".$content.'endstream','<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>'];$pdf="%PDF-1.4\n";$offset=[0];foreach($objects as $i=>$o){$offset[]=strlen($pdf);$pdf.=($i+1)." 0 obj\n$o\nendobj\n";}$start=strlen($pdf);$pdf.="xref\n0 7\n0000000000 65535 f \n";foreach(array_slice($offset,1) as $o)$pdf.=sprintf("%010d 00000 n \n",$o);return $pdf."trailer\n<< /Size 7 /Root 1 0 R >>\nstartxref\n$start\n%%EOF\n";
 }
}
