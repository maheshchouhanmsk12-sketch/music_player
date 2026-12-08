<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once('db_connect.php');
if (empty($_SESSION['user_id'])) {
    header('Location: ./admin/login.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title> Simple Music Player App</title>
    <link rel="icon" href="./images/logo1.jpg">
    <link rel="stylesheet" href="./font-awesome/css/all.min.css">
    <link rel="stylesheet" href="./css/bootstrap.min.css">
    <link rel="stylesheet" href="./css/styles.css">
    <script src="./font-awesome/js/all.min.js"></script>
    <script src="./js/jquery-3.6.0.min.js"></script>
    <script src="./js/popper.min.js"></script>
    <script src="./js/bootstrap.min.js"></script>
    <script src="./js/script.js"></script>
</head>

<body class="text-light bg-dark bg-gradient">
    <script>
        start_loader();
    </script>
    <main>
        <div class="col-lg-12">
            <div class="container d-flex justify-content-end align-items-center pt-3 gap-2">
                <span class="badge bg-secondary rounded-0"><i class="fa fa-user me-1"></i> <?= htmlspecialchars((string)($_SESSION['username'] ?? 'admin'), ENT_QUOTES, 'UTF-8') ?></span>
                <a href="./db_setup.php" class="btn btn-outline-info btn-sm rounded-0"><i class="fa fa-database me-1"></i> DB Setup</a>
                <a href="./logout.php" class="btn btn-outline-danger btn-sm rounded-0"><i class="fa fa-sign-out-alt me-1"></i> Logout</a>
            </div>
            <h1 class="fw-bolder text-center" id="project-title">Simple Music Player App in PHP and jQuery</h1>
        </div>
        <div class="clear-fix my-5"></div>
        <div  class="container w-100">
            <div class="col-12">
                <div class="row">
                 <div class="col-lg-6 col-md-6 col-sm-12 col-xs-12">
                    <div class="card rounded-0 shadow">
                        <div class="card-header py-1 text-dark">
                            <div class="d-flex w-100">
                                <h5 class="card-title col-auto flex-grow-1 flex-shrink-1">Music List</h5>
                                <div class="col-auto">
                                    <a href="./db_setup.php" class="btn btn-outline-secondary rounded-0 btn-sm me-1" title="Database Setup"><i class="fa fa-database"></i> DB Setup</a>
                                    <button class="btn btn-primary rounded-0 btn-sm" data-bs-toggle="modal" data-bs-target="#music_modal" type="button"><i class="fa fa-plus"></i> Add</button>
                                </div>
                            </div>
                        </div>
                        <div class="card-body">
                            <?php if(!($conn instanceof mysqli)): ?>
                            <div class="alert alert-warning rounded-0 mb-3">
                                <strong>Database not connected.</strong>
                                <?php if(!empty($db_error)): ?>
                                    <div class="small mt-1"><?= htmlspecialchars($db_error, ENT_QUOTES, 'UTF-8') ?></div>
                                <?php endif; ?>
                                <div class="mt-2">
                                    <a href="./db_setup.php" class="btn btn-sm btn-dark rounded-0"><i class="fa fa-database"></i> Open 1-Click DB Setup</a>
                                </div>
                            </div>
                            <?php elseif(!db_table_exists($conn, 'music_list')): ?>
                            <div class="alert alert-info rounded-0 mb-3">
                                <strong>Database connected, but tables are not imported yet.</strong>
                                <div class="mt-2">
                                    <a href="./db_setup.php" class="btn btn-sm btn-primary rounded-0"><i class="fa fa-database"></i> Run 1-Click DB Import</a>
                                </div>
                            </div>
                            <?php endif; ?>
                            <ul class="list-group" id="music-list">
                                <?php 
                                $music = ($conn instanceof mysqli && db_table_exists($conn, 'music_list'))
                                    ? @$conn->query('SELECT * FROM `music_list` order by title asc')
                                    : false;
                                if($music && $music instanceof mysqli_result):
                                while($row = $music->fetch_assoc()):
                                    $rawImgPath = (string)($row['image_path'] ?? '');
                                    $imgFile = $rawImgPath !== '' ? explode("?", $rawImgPath)[0] : '';
                                    $displayImgPath = ($imgFile !== '' && is_file($imgFile)) ? $rawImgPath : "./images/music-logo.jpg";
                                    $safeTitle = htmlspecialchars((string)($row['title'] ?? ''), ENT_QUOTES, 'UTF-8');
                                ?>
                                <li class="list-group-item list-group-item-action item" data-id="<?= (int)$row['id'] ?>">
                                    <div class="d-flex w-100 align-items-center">
                                        <div class="col-auto pe-2">
                                            <img src="<?= htmlspecialchars($displayImgPath, ENT_QUOTES, 'UTF-8') ?>" alt="" class="img-thumbnail bg-gradient bg-dark mini-display-img">
                                        </div>
                                        <div class="col-auto flex-grow-1 flex-shrink-1">
                                            <p class="m-0 text-truncate" title="<?= $safeTitle ?>"><?= $safeTitle ?></p>
                                        </div>
                                        <div class="col-auto px-2">
                                            <button class="btn btn-outline-secondary btn-sm rounded-circle play" data-id="<?= (int)$row['id'] ?>" data-type="pause"><i class="fa fa-play"></i></button>
                                            <button class="btn btn-outline-primary btn-sm rounded-circle edit" data-id="<?= (int)$row['id'] ?>"><i class="fa fa-edit"></i></button>
                                            <button class="btn btn-outline-danger btn-sm rounded-circle delete" data-id="<?= (int)$row['id'] ?>"><i class="fa fa-trash"></i></button>
                                        </div>
                                    </div>
                                </li>
                                <?php endwhile; endif; ?>
                            </ul>
                        </div>
                    </div>
                 </div>
                 <div class="col-lg-6 col-md-6 col-sm-12 col-xs-12">
                        <div class="col-md-12 text-center">
                            <img src="./images/music-logo.jpg" alt="" id="display-img" class="img-fluid border bg-gradient bg-dark">
                        </div>
                        <h4><b id="inplay-title">---</b></h4>
                        <small class="text-muted" id="inplay-duration">--:--</small>
                        <hr>
                        <p id="inplay-description">---</p>
                        <div class="d-flex w-100 justify-content-center">
                            <div class="mx-1">
                                <button class="btn btn-sm btn-light bg-gradient text-dark" id="prev-btn"><i class="fa fa-step-backward"></i></button>
                            </div>
                            <div class="mx-1">
                                <button class="btn btn-sm btn-light bg-gradient text-dark" id="play-btn" data-value="play"><i class="fa fa-play"></i></button>
                            </div>
                            <div class="mx-1">
                                <button class="btn btn-sm btn-light bg-gradient text-dark" id="stop-btn"><i class="fa fa-stop"></i></button>
                            </div>
                            <div class="mx-1">
                                <button class="btn btn-sm btn-light bg-gradient text-dark" id="next-btn"><i class="fa fa-step-forward"></i></button>
                            </div>
                        </div>
                        <div class="d-flex">
                            <div class="mx-1">
                                <span id="currentTime">--:--</span>
                            </div>
                            <div id="range-holder" class="mx-1">
                                <input type="range" id="playBackSlider" value="0">
                            </div>
                            <div class="mx-1">
                                <span id="vol-icon"><i class="fa fa-volume-up"></i></span> <input type="range" value="100" id="volume">
                            </div>
                        </div>
                 </div>
                </div>
            </div>
        </div>

        <div class="modal text-dark" id="music_modal" tabindex="-1">
            <div class="modal-dialog modal-dialog-centered modal-md">
                <div class="modal-content rounded-0">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fa fa-music"></i> Add New Music</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="container-fluid">
                        <form action="" id="music-form">
                            <input type="hidden" name="id" >
                            <div class="form-group mb-3">
                                <label for="title" class="control-label">Title</label>
                                <input type="text" name="title" id="title" class="form-control form-control-sm rounded-0" required placeholder="XYZ Music">
                            </div>
                            <div class="form-group mb-3">
                                <label for="description" class="control-label">Description</label>
                                <textarea rows="3" name="description" id="description" class="form-control form-control-sm rounded-0" required placeholder="Write the description here"></textarea>
                            </div>
                            <div class="form-group mb-3">
                                <label for="audio" class="control-label">Audio File</label>
                                <input type="file" name="audio" id="audio" class="form-control form-control-sm rounded-0" required accept="audio/*" onchange="displayFileText(this)">
                            </div>
                            <div class="form-group mb-3">
                                <label for="img" class="control-label">Display Image</label>
                                <input type="file" name="img" id="img" class="form-control form-control-sm rounded-0" accept="image/*" onchange="displayImg(this,'dImage')">
                            </div>
                            <div class="form-group mb-3 text-center">
                                <div class="col-md-6">
                                <img src="./images/music-logo.jpg" alt="Image" class="img-fluid img-thumbnail bg-gradient bg-dark" id="dImage">
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-primary btn-sm rounded-0" form="music-form">Save</button>
                    <button type="button" class="btn btn-secondary btn-sm rounded-0" data-bs-dismiss="modal">Close</button>
                </div>
                </div>
            </div>
        </div>
        <div class="modal text-dark" id="update_music_modal" tabindex="-1">
            <div class="modal-dialog modal-dialog-centered modal-md">
                <div class="modal-content rounded-0">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fa fa-music"></i> Update Music Data</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="container-fluid">
                        <form action="" id="update-music-form">
                            <input type="hidden" name="id" >
                            <div class="form-group mb-3">
                                <label for="title2" class="control-label">Title</label>
                                <input type="text" name="title" id="title2" class="form-control form-control-sm rounded-0" required placeholder="XYZ Music">
                            </div>
                            <div class="form-group mb-3">
                                <label for="description2" class="control-label">Description</label>
                                <textarea rows="3" name="description" id="description2" class="form-control form-control-sm rounded-0" required placeholder="Write the description here"></textarea>
                            </div>
                            <div class="form-group mb-3">
                                <label for="audio2" class="control-label">Audio File</label>
                                <input type="file" name="audio" id="audio2" class="form-control form-control-sm rounded-0" accept="audio/*" onchange="displayFileText(this)">
                                <small><i><span class="text-muted">Current:</span> <span id="audio-current"></span></i></small>
                            </div>
                            <div class="form-group mb-3">
                                <label for="img2" class="control-label">Display Image</label>
                                <input type="file" name="img" id="img2" class="form-control form-control-sm rounded-0" accept="image/*" onchange="displayImg(this,'dImage2')">
                            </div>
                            <div class="form-group mb-3 text-center">
                                <div class="col-md-6">
                                <img src="./images/music-logo.jpg" alt="Image" class="img-fluid img-thumbnail bg-gradient bg-dark" id="dImage2">
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-primary btn-sm rounded-0" form="update-music-form">Save</button>
                    <button type="button" class="btn btn-secondary btn-sm rounded-0" data-bs-dismiss="modal">Close</button>
                </div>
                </div>
            </div>
        </div>
    </main>
</body>
<?php if(isset($conn) && $conn instanceof mysqli) @$conn->close(); ?>
</html>