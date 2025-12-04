<?php
// includes/seed_users.php
// Run once to seed institutions and users. After running delete or protect this file.

require_once __DIR__ . '/db.php';

$institutions = [
  ['code'=>'ICON','name'=>'ICON - Nursing','email'=>'nursing-ao@icon.ac.in'],
  ['code'=>'SVDC','name'=>'Sri Venkateshwaraa Dental College','email'=>'dental-ao@svdcpondy.ac.in'],
  ['code'=>'SVMCH','name'=>'SVMCH - Medical','email'=>'medical-ao@svmchrc.ac.in'],
  ['code'=>'SVCPMS','name'=>'Paramedical Science','email'=>'ao@svcpms.ac.in'],
  ['code'=>'SVCPP','name'=>'Pharmacy','email'=>'pharmacy-ao@svcppondy.ac.in'],
  ['code'=>'SVCET','name'=>'Engineering and Technology','email'=>'engineering-ao@svcet.ac.in'],
  ['code'=>'SVV','name'=>'SVV','email'=>'svv-ao@svv.ac.in'],
  ['code'=>'SVG','name'=>'SVG','email'=>'svg-srivenkateshwara.edu.in']
];

$pdo->beginTransaction();
$instStmt = $pdo->prepare('INSERT IGNORE INTO institutions (code, name, email) VALUES (?,?,?)');
foreach($institutions as $i) {
    $instStmt->execute([$i['code'],$i['name'],$i['email']]);
}

// Users and the passwords. ALL passwords are "Best@2025" as requested.
$users = [
  ['email'=>'digital@srivenkateshwara.edu.in','name'=>'Super Admin','role'=>'super_admin','password'=>'Best@2025','institution_code'=>null],
  ['email'=>'management@srivenkateshwara.edu.in','name'=>'Management','role'=>'management','password'=>'Best@2025','institution_code'=>null],
  ['email'=>'medical-ao@svmchrc.ac.in','name'=>'SVMCH Admin','role'=>'institution_admin','password'=>'Best@2025','institution_code'=>'SVMCH'],
  ['email'=>'dental-ao@svdcpondy.ac.in','name'=>'Dental Admin','role'=>'institution_admin','password'=>'Best@2025','institution_code'=>'SVDC'],
  ['email'=>'nursing-ao@icon.ac.in','name'=>'Nursing Admin','role'=>'institution_admin','password'=>'Best@2025','institution_code'=>'ICON'],
  ['email'=>'physiotherapy-ao@svcopt.ac.in','name'=>'Physio Admin','role'=>'institution_admin','password'=>'Best@2025','institution_code'=>'SVCOPT'],
  ['email'=>'ao@svcpms.ac.in','name'=>'Paramedical Admin','role'=>'institution_admin','password'=>'Best@2025','institution_code'=>'SVCPMS'],
  ['email'=>'pharmacy-ao@svcppondy.ac.in','name'=>'Pharmacy Admin','role'=>'institution_admin','password'=>'Best@2025','institution_code'=>'SVCPP'],
  ['email'=>'engineering-ao@svcet.ac.in','name'=>'Engg Admin','role'=>'institution_admin','password'=>'Best@2025','institution_code'=>'SVCET'],
  ['email'=>'svv-ao@svv.ac.in','name'=>'SVV Admin','role'=>'institution_admin','password'=>'Best@2025','institution_code'=>'SVV'],
  ['email'=>'svg-srivenkateshwara.edu.in','name'=>'SVG Admin','role'=>'institution_admin','password'=>'Best@2025','institution_code'=>'SVG'],
];

$userInsert = $pdo->prepare('INSERT IGNORE INTO users (email,password,name,role,institution_id) VALUES (?,?,?,?,?)');
foreach($users as $u) {
    $inst_id = null;
    if (!empty($u['institution_code'])) {
        $stmt = $pdo->prepare('SELECT id FROM institutions WHERE code = ?');
        $stmt->execute([$u['institution_code']]);
        $row = $stmt->fetch();
        if ($row) $inst_id = $row['id'];
    }
    $hash = password_hash($u['password'], PASSWORD_DEFAULT);
    $userInsert->execute([$u['email'],$hash,$u['name'],$u['role'],$inst_id]);
}

$pdo->commit();
echo "Seeding completed.\n";
