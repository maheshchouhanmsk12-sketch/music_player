const loaderHTML = document.createElement('div');
loaderHTML.setAttribute('id', 'pre-loader');
loaderHTML.innerHTML = "<div id='loader-container'><div></div><div></div><div></div></div>";
window.start_loader = function() {
    if (!document.getElementById('pre-loader') || (!!document.getElementById('pre-loader') && document.getElementById('pre-loader').length <= 0)) {
        document.querySelector('body').appendChild(loaderHTML);
    }
}
window.end_loader = function() {
    if (!!document.getElementById('pre-loader')) {
        document.getElementById('pre-loader').remove();
    }
}

function displayImg(input, displayTo) {
    if (input.files && input.files[0]) {
        var reader = new FileReader();
        reader.onload = function(e) {
            $('#' + displayTo).attr('src', e.target.result);
            $(input).siblings('.custom-file-label').html(input.files[0].name)
        }

        reader.readAsDataURL(input.files[0]);
    } else {
        $('#' + displayTo).attr('src', "./images/music-logo.jpg");
        $(input).siblings('.custom-file-label').html("Choose File")
    }
}

function displayFileText(input) {
    if (input.files && input.files[0] && input.files[0].name)
        $(input).siblings('.custom-file-label').html(input.files[0].name);
    else
        $(input).siblings('.custom-file-label').html("Choose File");
}
var audio = new Audio();
var slider;
var currentPlayID;
$(function() {
    setTimeout(() => {
        end_loader()
    }, 500)
    // Preload first track info into the player panel without auto-playing
    var $firstItem = $('#music-list .item').first();
    if ($firstItem.length > 0) {
        var firstId = $firstItem.attr('data-id');
        $.ajax({
            url: './get_data.php',
            method: 'POST',
            data: { id: firstId },
            dataType: 'json',
            success: function(resp) {
                if (resp && resp.status === 'success' && resp.data) {
                    currentPlayID = resp.data.id;
                    $('#display-img').attr('src', resp.data.image_path || './images/music-logo.jpg');
                    $('#inplay-title').text(resp.data.title || '---');
                    $('#inplay-description').text(resp.data.description || '---');
                    if (resp.data.audio_path) {
                        audio.setAttribute('src', resp.data.audio_path);
                        audio.onloadedmetadata = function() {
                            if (isFinite(audio.duration) && audio.duration > 0) {
                                $('#inplay-duration').text(String(Math.floor(audio.duration / 60)).padStart(2, '0') + ":" + String(Math.floor(audio.duration % 60)).padStart(2, '0'));
                            }
                        };
                    }
                }
            }
        });
    }
    $('#music-form, #update-music-form').submit(function(e) {
        e.preventDefault()
        var _this = $(this)
        $('.err-msg').remove();
        var el = $('<div>')
        el.addClass("alert alert-danger err-msg")
        el.hide()
        start_loader();
        $.ajax({
            url: "./save_music.php",
            data: new FormData($(this)[0]),
            cache: false,
            contentType: false,
            processData: false,
            method: 'POST',
            type: 'POST',
            dataType: 'json',
            error: err => {
                console.error(err)
                alert("An error occured");
                end_loader();
            },
            success: function(resp) {
                if (typeof resp == 'object' && resp.status == 'success') {
                    alert(resp.msg);
                    location.replace('./index.php');
                } else if (resp.status == 'failed' && !!resp.msg) {
                    el.text(resp.msg)
                    _this.prepend(el)
                    el.show('slow')
                } else {
                    alert("An error occured");
                    console.error(resp)
                }
                $("html, body, .modal").scrollTop(0);
                end_loader()
            }
        })
    })
    $('.edit').click(function() {
        var id = $(this).attr('data-id')
        start_loader();
        $.ajax({
            url: './get_data.php',
            method: "POST",
            data: { id: id },
            dataType: 'json',
            error: err => {
                console.error(err)
                alert("An error occurred");
                end_loader()
            },
            success: function(resp) {
                var _modal = $('#update_music_modal')
                if (resp.status == 'success') {
                    var data = resp.data;
                    _modal.find('[name="id"]').val(data.id)
                    _modal.find('#title2').val(data.title)
                    _modal.find('#description2').val(data.description)
                    var audioPath = (data.audio_path || '').replace("./audio/", "");
                    audioPath = audioPath.split("?")[0];
                    _modal.find('#audio-current').text(audioPath)
                    _modal.find('#dImage2').attr('src', data.image_path || './images/music-logo.jpg')
                    _modal.modal('show')
                } else {
                    console.error(resp)
                    alert((resp && resp.error) ? resp.error : "An error occurred");
                }
                end_loader()

            }
        })
    })
    $('.delete').click(function() {
        var id = $(this).attr('data-id')
        var conf = confirm("Are you sure to delete this audio?");
        if (conf === true) {
            location.replace("./delete_img.php?id=" + id)
        }
    })
    $('.play').click(function() {
        var _this = $(this)
        var id = $(this).attr('data-id')
        var type = $(this).attr('data-type')
        if (type == 'play') {
            $('#play-btn').trigger('click');
            return;
        }
        if (type == 'pause') {
            start_loader();
            $.ajax({
                url: './get_data.php',
                method: "POST",
                data: { id: id },
                dataType: 'json',
                error: err => {
                    console.error(err)
                    alert("An error occurred");
                    end_loader()
                },
                success: function(resp) {
                    var _modal = $('#update_music_modal')
                    if (resp.status == 'success') {
                        var data = resp.data
                        currentPlayID = data.id
                        $('#display-img').attr('src', data.image_path);
                        $('#inplay-title').text(data.title);
                        $('#inplay-description').text(data.description);
                        audio.setAttribute('src', data.audio_path)
                        audio.currentTime = 0;
                        audio.play();
                        $('.play').attr('data-type', 'pause')
                        _this.attr('data-type', 'play')
                        $('.play').removeClass('btn-outline-success btn-outline-secondary').addClass('btn-outline-secondary')
                        _this.removeClass('btn-outline-success btn-outline-secondary').addClass('btn-outline-success')
                        $('#play-btn').attr('data-value', 'pause')
                        $('#play-btn').html('<i class="fa fa-pause"></i>').focus()
                        $('#inplay-duration').text("--:--")
                        var updateDuration = function() {
                            if (isFinite(audio.duration) && audio.duration > 0) {
                                var mins = String(Math.floor(audio.duration / 60)).padStart(2, '0');
                                var secs = String(Math.floor(audio.duration % 60)).padStart(2, '0');
                                $('#inplay-duration').text(mins + ":" + secs);
                            }
                        };
                        audio.onloadedmetadata = updateDuration;
                        setTimeout(updateDuration, 500);

                        if (slider) clearInterval(slider);
                        slider = setInterval(() => {
                            if (isFinite(audio.duration) && audio.duration > 0) {
                                updateDuration();
                                var current_slide = (audio.currentTime / audio.duration) * 100;
                                $('#playBackSlider').val(current_slide)
                                $('#currentTime').text(String(Math.floor(audio.currentTime / 60)).padStart(2, '0') + ":" + String(Math.floor(audio.currentTime % 60)).padStart(2, '0'))
                            }
                        }, 500)
                    } else {
                        console.error(resp)
                        alert((resp && resp.error) ? resp.error : "An error occurred");
                    }
                    setTimeout(() => {
                        end_loader()
                    }, 500)

                }
            })
        }
    })
    $('#play-btn').click(function() {
        if (audio.src != '') {
            var action = $(this).attr('data-value')
            if (action == "pause") {
                $(this).attr('data-value', 'play')
                $('#play-btn').html('<i class="fa fa-play"></i>')
                audio.pause();
                if (currentPlayID) {
                    $('#music-list .item[data-id="' + currentPlayID + '"] .play')
                        .attr('data-type', 'pause')
                        .removeClass('btn-outline-success')
                        .addClass('btn-outline-secondary');
                }
            } else {
                $(this).attr('data-value', 'pause')
                $('#play-btn').html('<i class="fa fa-pause"></i>')
                audio.play();
                if (currentPlayID) {
                    $('.play').attr('data-type', 'pause').removeClass('btn-outline-success').addClass('btn-outline-secondary');
                    $('#music-list .item[data-id="' + currentPlayID + '"] .play')
                        .attr('data-type', 'play')
                        .removeClass('btn-outline-secondary')
                        .addClass('btn-outline-success');
                }
                if (slider) clearInterval(slider);
                slider = setInterval(() => {
                    if (isFinite(audio.duration) && audio.duration > 0) {
                        var current_slide = (audio.currentTime / audio.duration) * 100;
                        $('#playBackSlider').val(current_slide);
                        $('#currentTime').text(String(Math.floor(audio.currentTime / 60)).padStart(2, '0') + ":" + String(Math.floor(audio.currentTime % 60)).padStart(2, '0'));
                    }
                }, 500);
            }
        }
    })
    $('#stop-btn').click(function() {
        if (audio.src != '') {
            $('#play-btn').html('<i class="fa fa-play"></i>')
            $('#play-btn').attr('data-value', 'play')
            audio.pause();
            audio.currentTime = 0;
        }
    })


    // Playback Slider Moved/Clicked Function
    $('#playBackSlider').on('input change', function() {
        if (audio.src != '' && isFinite(audio.duration) && audio.duration > 0) {
            audio.currentTime = (audio.duration * ($(this).val() / 100));
            $('#currentTime').text(String(Math.floor(audio.currentTime / 60)).padStart(2, '0') + ":" + String(Math.floor(audio.currentTime % 60)).padStart(2, '0'))
        }
    })

    // volume slider
    $('#volume').on('input change', function() {
        var vol = $(this).val() / 100
        audio.volume = vol
        if (vol == 0) {
            $('#vol-icon').html('<i class="fa fa-volume-off"></i>')
        } else if (vol < .5) {
            $('#vol-icon').html('<i class="fa fa-volume-down"></i>')
        } else {
            $('#vol-icon').html('<i class="fa fa-volume-up"></i>')
        }
    })

    // Next Btn
    $('#next-btn').click(function() {
        if (currentPlayID > 0) {
            var currentIndex = $('#music-list .item[data-id="' + currentPlayID + '"]').index();
            var $next = $('#music-list .item').eq(currentIndex + 1);
            if ($next.length > 0) {
                $next.find('.play').attr('data-type', 'pause').trigger('click');
            }
        }
    })
    // Previous Btn
    $('#prev-btn').click(function() {
        if (currentPlayID > 0) {
            var currentIndex = $('#music-list .item[data-id="' + currentPlayID + '"]').index();
            if ((currentIndex - 1) <= -1) {
                audio.currentTime = 0;
            } else {
                var $prev = $('#music-list .item').eq(currentIndex - 1);
                if ($prev.length > 0) {
                    $prev.find('.play').attr('data-type', 'pause').trigger('click');
                }
            }
        }
    })
    audio.onended = function() {
        var currentIndex = $('#music-list .item[data-id="' + currentPlayID + '"]').index();
        var $next = $('#music-list .item').eq(currentIndex + 1);
        if ($next.length > 0) {
            $next.find('.play').attr('data-type', 'pause').trigger('click');
        } else if (audio.src != '') {
            $('#play-btn').html('<i class="fa fa-play"></i>');
            $('#play-btn').attr('data-value', 'play');
            audio.pause();
            audio.currentTime = 0;
        }
    }
})