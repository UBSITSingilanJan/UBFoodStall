<?php
class Customer {
    private PDO $pdo;
    public function __construct(PDO $pdo) { $this->pdo = $pdo; }
    public function email_exists($email) {
        $q = $this->pdo->prepare('SELECT 1 FROM users WHERE email = :email LIMIT 1');
        $q->execute([':email' => $email]); return (bool)$q->fetchColumn();
    }
    public function insert_data($firstname,$lastname,$email,$department,$year_level,$user_type,$password,$role='Customer') {
        $q = $this->pdo->prepare("INSERT INTO users (firstname,lastname,email,department,year_level,user_type,password,role) VALUES (:fn,:ln,:email,:department,:year,:type,:password,'Customer')");
        return $q->execute([':fn'=>$firstname,':ln'=>$lastname,':email'=>$email,':department'=>$department,':year'=>$year_level,':type'=>$user_type,':password'=>password_hash($password,PASSWORD_DEFAULT)]);
    }
    public function login($email,$password) {
        $q=$this->pdo->prepare("SELECT * FROM users WHERE email=:email AND role='Customer' LIMIT 1");
        $q->execute([':email'=>$email]); $row=$q->fetch();
        return ($row && password_verify($password,$row['password'])) ? $row : false;
    }
}
