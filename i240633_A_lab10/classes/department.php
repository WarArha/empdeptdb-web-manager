<?php
/*
 * department.php
 * Department class — encapsulates all operations on the dept table
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/database.php';

class department
{
    private $db;
    public function __construct() {
        $this->db = Database::getInstance();
    }

// this function would display all the dept from dept table 
    public function get_all()
    {
        $sql  = "SELECT * FROM dept";
        $stmt = $this->db->executeQuery($sql);
        return $this->db->fetchAll($stmt);
    }


    // this function with display all the departments 
    // records based on search using dept number
    public function get_dept($deptno)
    {
        $sql  = "SELECT * FROM dept WHERE DEPTNO = $deptno";
        $stmt = $this->db->executeQuery($sql);
        return $this->db->fetchAll($stmt);
    }

    // this function word allow the user to 
    // add dept into the dept table
    // here we would use an array of data which would be passed by index
    public function add_dept($data)
    {
        $sql = "insert into dept (DEPTNO, DNAME, LOC)
                VALUES ('{$data['deptno']}', '{$data['dname']}', '{$data['loc']}')";
        $stmt = $this->db->executeQuery($sql);
        return $stmt ? true : false;
    }
    //this function would delete dept based on the 
    // search using dept number.

    public function delete($deptno)
    {
        $sql  = "DELETE FROM dept WHERE DEPTNO = $deptno";
        $stmt = $this->db->executeQuery($sql);
        return $stmt ? true : false;
    }

    //this function would allow the user to update a record on 
    // the basis of its dept number
    public function update($deptno, $data)
    {
        $sql  = "UPDATE dept SET
                 DNAME = '{$data['dname']}',
                 LOC   = '{$data['loc']}'
                 WHERE DEPTNO = $deptno";
        $stmt = $this->db->executeQuery($sql);
        return $stmt ? true : false;
    }
}
?>