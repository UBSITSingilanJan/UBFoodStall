<?php
class Vendor {
    private PDO $pdo;
    public function __construct(PDO $pdo) { $this->pdo=$pdo; }
    public function email_exists($email,$except_id=0) {
        $q=$this->pdo->prepare('SELECT 1 FROM users WHERE email=:email AND User_ID<>:id LIMIT 1');
        $q->execute([':email'=>$email,':id'=>$except_id]); return (bool)$q->fetchColumn();
    }
    public function insert_data($firstname,$lastname,$contact,$email,$password,$role,$location,$stallname) {
        $this->pdo->beginTransaction();
        try {
            $q=$this->pdo->prepare("INSERT INTO users(firstname,lastname,contact,email,password,role) VALUES(:fn,:ln,:contact,:email,:password,'Vendor')");
            $q->execute([':fn'=>$firstname,':ln'=>$lastname,':contact'=>$contact,':email'=>$email,':password'=>password_hash($password,PASSWORD_DEFAULT)]);
            $id=(int)$this->pdo->lastInsertId();
            $s=$this->pdo->prepare('INSERT INTO food_stall(Vendor_ID,location,stallname) VALUES(:id,:location,:name)');
            $s->execute([':id'=>$id,':location'=>$location,':name'=>$stallname]);
            $this->pdo->commit(); return true;
        } catch (Throwable $e) { if($this->pdo->inTransaction()) $this->pdo->rollBack(); throw $e; }
    }
    public function login($email,$password) {
        $q=$this->pdo->prepare("SELECT * FROM users WHERE email=:email AND role='Vendor' LIMIT 1");
        $q->execute([':email'=>$email]); $row=$q->fetch();
        return ($row && password_verify($password,$row['password'])) ? $row : false;
    }
    public function fetch_data() {
        $q=$this->pdo->query("SELECT u.User_ID AS Vendor_ID,u.firstname,u.lastname,u.contact,u.email,s.Stall_ID,s.location,s.status,s.stallname FROM users u JOIN food_stall s ON s.Vendor_ID=u.User_ID WHERE u.role='Vendor' ORDER BY u.User_ID DESC,s.Stall_ID");
        return $q->fetchAll();
    }
    public function find_stalls($id) { $q=$this->pdo->prepare('SELECT * FROM food_stall WHERE Vendor_ID=:id ORDER BY Stall_ID'); $q->execute([':id'=>$id]); return $q->fetchAll(); }
    public function find_stall($id,$stallId=0) {
        $selected=(int)$stallId ?: (int)($_GET['stall_id'] ?? $_SESSION['active_stall_id'] ?? 0);
        if($selected) { $q=$this->pdo->prepare('SELECT * FROM food_stall WHERE Vendor_ID=:id AND Stall_ID=:stall LIMIT 1'); $q->execute([':id'=>$id,':stall'=>$selected]); $row=$q->fetch(); if($row){$_SESSION['active_stall_id']=(int)$row['Stall_ID'];return $row;} }
        $q=$this->pdo->prepare('SELECT * FROM food_stall WHERE Vendor_ID=:id ORDER BY Stall_ID LIMIT 1'); $q->execute([':id'=>$id]); $row=$q->fetch(); if($row) $_SESSION['active_stall_id']=(int)$row['Stall_ID']; return $row;
    }
    public function delete_data($id) {
        $this->pdo->beginTransaction();
        try { $this->pdo->prepare('DELETE FROM food_stall WHERE Vendor_ID=:id')->execute([':id'=>$id]); $this->pdo->prepare("DELETE FROM users WHERE User_ID=:id AND role='Vendor'")->execute([':id'=>$id]); $this->pdo->commit(); return true; }
        catch(Throwable $e){if($this->pdo->inTransaction())$this->pdo->rollBack();throw $e;}
    }
    public function update_data($id,$stallId,$fn,$ln,$contact,$email,$password,$role,$location,$stallname) {
        $this->pdo->beginTransaction();
        try {
            $sql='UPDATE users SET firstname=:fn,lastname=:ln,contact=:contact,email=:email'.($password!==''?',password=:password':'')." WHERE User_ID=:id AND role='Vendor'";
            $p=[':fn'=>$fn,':ln'=>$ln,':contact'=>$contact,':email'=>$email,':id'=>$id]; if($password!=='')$p[':password']=password_hash($password,PASSWORD_DEFAULT);
            $this->pdo->prepare($sql)->execute($p);
            $this->pdo->prepare('UPDATE food_stall SET location=:location,stallname=:name WHERE Stall_ID=:stall AND Vendor_ID=:id')->execute([':location'=>$location,':name'=>$stallname,':stall'=>$stallId,':id'=>$id]);
            $this->pdo->commit(); return true;
        } catch(Throwable $e){if($this->pdo->inTransaction())$this->pdo->rollBack();throw $e;}
    }
    public function show_update_data($id,$stallId=0) {
        $sql="SELECT u.User_ID AS Vendor_ID,u.firstname,u.lastname,u.contact,u.email,s.* FROM users u JOIN food_stall s ON s.Vendor_ID=u.User_ID WHERE u.User_ID=:id AND u.role='Vendor'"; $p=[':id'=>$id];
        if($stallId){$sql.=' AND s.Stall_ID=:stall';$p[':stall']=$stallId;} $sql.=' ORDER BY s.Stall_ID LIMIT 1';
        $q=$this->pdo->prepare($sql);$q->execute($p);return $q->fetch();
    }
}
