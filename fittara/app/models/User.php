
<?php

class User
{
    private $collection;

    public function __construct($collection)
    {
        $this->collection = $collection;
    }

    // 1. Mencari pengguna aktif berdasarkan email
    public function findActiveByEmail($email)
    {
        return $this->collection->findOne([
            'email' => strtolower(trim($email)),
            'is_active' => true
        ]);
    }

    // 2. Memeriksa apakah email sudah terdaftar
    public function emailExists($email)
    {
        return $this->collection->countDocuments([
            'email' => strtolower(trim($email))
        ]) > 0;
    }

    // 3. Mendaftarkan pengguna baru
    public function createCustomer($name, $email, $password)
    {
        return $this->collection->insertOne([
            'name' => trim($name),
            'email' => strtolower(trim($email)),
            'password' => password_hash(
                $password,
                PASSWORD_DEFAULT
            ),
            'phone' => '',
            'role' => 'customer',
            'created_at' => new MongoDB\BSON\UTCDateTime(),
            'is_active' => true
        ]);
    }
}
