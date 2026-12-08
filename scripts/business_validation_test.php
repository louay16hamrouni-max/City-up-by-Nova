<?php
// Local, non-destructive smoke test. No connection to MySQL is made.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
declare_test();
function declare_test(): void {
    $root=dirname(__DIR__);
    require $root.'/app/Models/BusinessAdvanced.php';
    require $root.'/app/Services/BusinessTicket.php';
    require $root.'/app/Models/BusinessOwner.php';
    $count=0;
    $test=function(bool $ok,string $name)use(&$count){if(!$ok){fwrite(STDERR,"FAIL: $name\n");exit(1);}echo "PASS: $name\n";$count++;};
    $test(BusinessAdvanced::ticketTotal(1,0,0)===15000,'adult 15 DT');
    $test(BusinessAdvanced::ticketTotal(0,1,0)===10000,'child 10 DT');
    $test(BusinessAdvanced::ticketTotal(2,1,0)===40000,'2 adults and 1 child: 40 DT');
    $test(BusinessAdvanced::ticketTotal(2,1,20)===32000,'20% promotion: 32 DT');
    $test(BusinessAdvanced::ticketTotal(1,1,100)===0,'100% promotion');
    $date=BusinessAdvanced::now()->format('Y-m-d');
    $test(BusinessAdvanced::discount(['promo_start'=>$date,'promo_end'=>$date,'discount'=>20])===20,'active promotion');
    $test(BusinessAdvanced::discount(['promo_start'=>null,'promo_end'=>null,'discount'=>20])===0,'no active promotion');
    $matrix=BusinessTicket::matrix('CU-7');
    $test(count($matrix)===21 && count($matrix[0])===21,'QR matrix size');
    $row=['id'=>7,'name'=>'Demo Cinema','slot'=>'2027-01-01 10:00:00','seats'=>3,'discount'=>20,'adult_count'=>2,'child_count'=>1,'total_millimes'=>32000];
    $pdf=BusinessTicket::pdf($row);
    $test(str_starts_with($pdf,'%PDF-1.4') && str_contains($pdf,'Total: 32.000 DT') && str_contains($pdf,'Savings: 8.000 DT'),'new PDF contains pricing and savings');
    $row['total_millimes']=null;
    $test(str_contains(BusinessTicket::pdf($row),'Price not recorded'),'legacy PDF does not invent price');
    // Verify ownership lookup operates only on the supplied, already scoped records.
    $m=(new ReflectionClass(BusinessOwner::class))->newInstanceWithoutConstructor();
    $test($m->findOwned([['id'=>1]],1)!==null && $m->findOwned([['id'=>1]],2)===null,'owned record lookup');
    $routes=require $root.'/app/routes.php';
    $test($routes['business-owner'][2]==='auth' && $routes['business-admin'][2]===['admin'],'route access declarations');
    if(isset($GLOBALS['argv'][1])) {file_put_contents($GLOBALS['argv'][1],$pdf);}
    echo "$count checks passed. MySQL and browser integration still require local testing.\n";
}
