<?php
include('connessione.php');

if (isset($_POST['idblog'])) {
    $idblog = $_POST['idblog'];
    
   
    $sql = "SELECT * FROM blog WHERE idblog = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $idblog);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $data = $result->fetch_assoc();
        echo json_encode($data);
    } else {
        echo json_encode(["success" => false, "message" => "Blog non trovato."]);
    }
    
    $stmt->close();
    $conn->close();
}
?>
