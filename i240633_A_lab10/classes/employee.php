<?php 

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/database.php';

class employee
{
    private $db;
    public function __construct() 
    {
        $this->db = Database::getInstance();
    }
    // this function would display all the employees from emp table 
    public function get_all()
    {
        $sql = "select * from emp";
        $stmt=$this->db->executeQuery($sql);
        return $this->db->fetchAll($stmt);    
    }

    // this function with display all the employee 
    // records based on search using employment number
    public function get_emp($empno)
    {
        $sql = "select * from emp e
        where e.EMPNO=$empno";
        $stmt=$this->db->executeQuery($sql);
        return $this->db->fetchAll($stmt);    
    }
    //this function would delete employees based on the 
    // search using employment number.
    public function delete($empno)
    {
        $sql = " delete from emp where emp.EMPNO=$empno";
        $stmt=$this->db->executeQuery($sql);
        if($stmt)
        {
            return true;
        }
        else 
            return false;
        
    }
    //this function would display all the employees 
    // together with the department details
    public function get_all_with_dept()
    {
        $sql = "select 
        e.EMPNO,
        e.ENAME,
        e.JOB,
        ISNULL(CAST(e.MGR AS VARCHAR), 'N/A')      AS MGR,
        ISNULL(CAST(e.HIREDATE AS VARCHAR), 'N/A') AS HIREDATE,
        e.SAL,
        ISNULL(CAST(e.COMM AS VARCHAR), 'N/A')     AS COMM,
        ISNULL(d.DNAME, 'N/A')                     AS DNAME,
        ISNULL(d.LOC, 'N/A')                       AS LOC

        from emp e , dept d
        where e.DEPTNO =d.DEPTNO 
        ";
        $stmt = $this->db->executeQuery($sql);
        return $this->db->fetchAll($stmt);
    }
    // this function word allow the user to 
    // add employee into the employee table
    // here we would use an array of data which would be passed by index
    public function add_emp($data) 
    {
        $mgr=($data['mgr']==='NULL')? 'NULL': $data['mgr'];
        $comm = ($data['comm']==='NULL')? 'NULL':$data['comm'];
        $hire_date=($data['hiredate']=='NULL')? 'NULL': "'" . $data['hiredate'] . "'";
        $sql="insert into emp (EMPNO, ENAME, JOB, MGR, HIREDATE, SAL, COMM, DEPTNO)
        values 
        ('{$data['empno']}','{$data['ename']}','{$data['job']}',$mgr,$hire_date,'{$data['sal']}',$comm,'{$data['deptno']}')
        
        ";
        $stmt = $this->db->executeQuery($sql);

        if ($stmt) {
            return true;
        }
        return false;
    }
    //this function would allow the user to update a record on 
    // the basis of its employment number
    public function update($empno,$data)
    {
        $sql="update emp set 
        ENAME={$data['ename']},
        JOB={$data['job']},    
        MGR={$data['mgr']},
        SAL={$data['sal']},
        COMM={$data['comm']},
        DEPTNO={$data['deptno']}
        
        where EMPNO=$empno";

        $stmt = $this->db->executeQuery($sql);

        if ($stmt) {
            return true;
        }
        return false;
    }
};