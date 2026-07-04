<?php
include("db.php");

if(isset($_POST['submit'])){

    $name = mysqli_real_escape_string($conn,$_POST['name']);
    $rating = intval($_POST['rating']);
    $feedback = mysqli_real_escape_string($conn,$_POST['feedback']);

    $query = "INSERT INTO reviews(user_name,rating,feedback)
              VALUES('$name','$rating','$feedback')";

    mysqli_query($conn,$query);

    echo "<script>alert('Thank you for your feedback!');</script>";
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Leave Review</title>
    <style>
        .reviews{
    padding:80px 8%;
}

.review-container{
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(280px,1fr));
    gap:25px;
    margin-top:40px;
}

.review-card{
    background:#fff;
    padding:25px;
    border-radius:15px;
    box-shadow:0 5px 15px rgba(0,0,0,.08);
}

.review-card h4{
    margin-bottom:10px;
}

.stars{
    color:#ffc107;
    font-size:20px;
    margin-bottom:12px;
}

.review-card p{
    color:#555;
    line-height:1.6;
}
    </style>
</head>
<body>

<h2>Give Your Feedback</h2>

<form method="POST">

    <input type="text"
           name="name"
           placeholder="Your Name"
           required>

    <br><br>

    <select name="rating" required>
        <option value="">Select Rating</option>
        <option value="5">⭐⭐⭐⭐⭐ (5)</option>
        <option value="4">⭐⭐⭐⭐ (4)</option>
        <option value="3">⭐⭐⭐ (3)</option>
        <option value="2">⭐⭐ (2)</option>
        <option value="1">⭐ (1)</option>
    </select>

    <br><br>

    <textarea
        name="feedback"
        placeholder="Write your experience..."
        rows="5"
        required></textarea>

    <br><br>

    <button type="submit" name="submit">
        Submit Review
    </button>

</form>

</body>
</html>