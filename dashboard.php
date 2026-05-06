<!DOCTYPE html>
<html>
<head>
<style>
body{
    margin:0;
    font-family:Arial;
}

.sidebar{
    width:200px;
    height:100vh;
    background:#2a5298;
    position:fixed;
    color:white;
    padding-top:20px;
}

.sidebar a{
    display:block;
    color:white;
    padding:10px;
    text-decoration:none;
}

.sidebar a:hover{
    background:#1e3c72;
}

.content{
    margin-left:210px;
    padding:20px;
}
</style>
</head>

<body>

<div class="sidebar">
    <h3 style="text-align:center;">Menu</h3>

    <a href="create_bon.php">➕ Ajouter Bon</a>
    <a href="bons_jour.php">📦 Bons du jour</a>
    <a href="recherche.php">🔍 Recherche</a>
</div>

<div class="content">
    <h2>Bienvenue 👋</h2>
</div>

</body>
</html>