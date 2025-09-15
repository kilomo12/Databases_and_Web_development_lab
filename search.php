<?php

include_once('connessione.php');


if (isset($_POST['keyword']) && isset($_POST['searchType'])) {
    $searchTerm = $_POST['keyword'];
    $searchType = $_POST['searchType'];

    
    if ($searchType == 'blog') {
        $sql = "SELECT idblog AS id, titoloblog AS title, datacreazione AS date, 'blog' AS type FROM blog WHERE titoloblog LIKE ? AND pubblicato = 1";
    } else if ($searchType == 'post') {
        $sql = "SELECT p.idpost AS id, p.titolopost AS title, p.datadicreazione AS date, 'post' AS type FROM post p JOIN blog b ON p.idblog = b.idblog WHERE p.titolopost LIKE ? AND b.pubblicato = 1";
    } else {
        die("Invalid search type.");
    }

    
    $stmt = $conn->prepare($sql);
    $searchTerm = "%{$searchTerm}%";
    $stmt->bind_param("s", $searchTerm);

   
    $stmt->execute();

   
    $result = $stmt->get_result();

    
    $output = '';
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            if ($row['type'] == 'blog') {
                $output .= '<a href="blog_details.php?id=' . htmlspecialchars($row['id']) . '" target="_blank"><h3>' . htmlspecialchars($row['title']) . '</h3></a>';
            } else if ($row['type'] == 'post') {
                $output .= '<a href="get_post_form.php?id=' . htmlspecialchars($row['id']) . '" target="_blank"><h3>' . htmlspecialchars($row['title']) . '</h3></a>';
            }
        }
    } else {
        $output = 'No results found';
    }

    
    $stmt->close();
    $conn->close();

   
    echo $output;
} else {
    die("Missing parameters.");
}
?>
