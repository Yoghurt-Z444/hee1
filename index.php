<?php
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        header('Content-Type: application/json');

        if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
            $maxFileSize = 2 * 1024 * 1024; // 2MB
            if ($_FILES['image']['size'] > $maxFileSize) {
                echo json_encode(['status' => 'error', 'message' => 'ขนาดไฟล์ไม่สามารถเกิน 2MB']);
                exit;
            }

            $targetDir = "files/";
            if (!is_dir($targetDir)) {
                mkdir($targetDir, 0777, true);
            }

            $fileName = basename($_FILES['image']['name']);
            $targetFilePath = $targetDir . time() . "_" . $fileName;
            $fileType = pathinfo($targetFilePath, PATHINFO_EXTENSION);
            
            $allowedTypes = ['jpg', 'jpeg', 'png', 'gif'];
            if (in_array(strtolower($fileType), $allowedTypes)) {
                if (move_uploaded_file($_FILES['image']['tmp_name'], $targetFilePath)) {
                    echo json_encode([
                        'status' => 'success',
                        'url' => $_SERVER['REQUEST_SCHEME'] . '://' . $_SERVER['HTTP_HOST'] . '/' . $targetFilePath
                    ]);
                    exit;
                } else {
                    echo json_encode(['status' => 'error', 'message' => 'เกิดข้อผิดพลาดในการอัพโหลดไฟล์']);
                    exit;
                }
            } else {
                echo json_encode(['status' => 'error', 'message' => 'ประเภทไฟล์ไม่ถูกต้อง']);
                exit;
            }
        } else {
            echo json_encode(['status' => 'error', 'message' => 'ไม่พบไฟล์หรือเกิดข้อผิดพลาด']);
            exit;
        }
    }
?>

    
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Itim&display=swap" rel="stylesheet">
    <title>อัพโหลดรูปภาพ</title>
    <link href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        * {
            font-family: "Itim", serif;
            font-weight: 400;
            font-style: normal;
        }
    </style>
</head>
<body class="min-h-screen bg-gradient-to-br from-indigo-500 to-purple-600 flex justify-center items-center p-4">
    
    <div class="bg-white p-8 rounded-2xl shadow-xl w-full max-w-md">
        <div class="text-center mb-8">
            <i class="ri-image-add-line text-5xl text-purple-600 mb-4 block"></i>
            <h1 class="text-3xl font-bold text-gray-800 mb-2">อัพโหลดรูปภาพ</h1>
            <p class="text-gray-600">รองรับไฟล์ JPG, JPEG, PNG และ GIF</p>
        </div>

        <form id="uploadForm" enctype="multipart/form-data">
            <div class="upload-area border-2 border-dashed border-purple-400 rounded-lg p-8 text-center cursor-pointer transition-all hover:bg-gray-50 mb-4">
                <i class="ri-upload-cloud-2-line text-3xl text-purple-600 mb-4 block"></i>
                <p class="text-gray-600 mb-4">คลิกหรือลากไฟล์มาที่นี่</p>
                <input type="file" name="image" id="image" accept="image/*" required class="hidden">
            </div>
            <img id="preview" src="#" alt="preview" class="hidden w-full rounded-lg mb-4">
            <button type="submit" disabled 
                    class="w-full bg-gradient-to-r from-indigo-500 to-purple-600 text-white py-3 px-8 rounded-full 
                           flex items-center justify-center gap-2 transition-all hover:-translate-y-0.5 hover:shadow-lg
                           disabled:opacity-70 disabled:cursor-not-allowed disabled:hover:translate-y-0">
                <i class="ri-upload-2-line"></i>
                <span>อัพโหลด</span>
            </button>
        </form>
    </div>

    <script>
        const imageInput = document.getElementById('image');
        const preview = document.getElementById('preview');
        const uploadBtn = document.querySelector('button[type="submit"]');
        const uploadArea = document.querySelector('.upload-area');

        uploadArea.addEventListener('dragover', (e) => {
            e.preventDefault();
            uploadArea.classList.add('bg-gray-50');
        });

        uploadArea.addEventListener('dragleave', () => {
            uploadArea.classList.remove('bg-gray-50');
        });

        uploadArea.addEventListener('drop', (e) => {
            e.preventDefault();
            uploadArea.classList.remove('bg-gray-50');
            if (e.dataTransfer.files.length) {
                imageInput.files = e.dataTransfer.files;
                handleFileSelect();
            }
        });

        uploadArea.addEventListener('click', () => {
            imageInput.click();
        });

        imageInput.addEventListener('change', handleFileSelect);

        function handleFileSelect() {
            const file = imageInput.files[0];
            if (file) {
                uploadBtn.disabled = false;
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.src = e.target.result;
                    preview.classList.remove('hidden');
                }
                reader.readAsDataURL(file);
            }
        }

        $('#uploadForm').on('submit', function(e) {
            e.preventDefault();
            let formData = new FormData(this);
            uploadBtn.disabled = true;
            uploadBtn.innerHTML = '<i class="ri-loader-4-line animate-spin"></i> <span>กำลังอัพโหลด...</span>';

            $.ajax({
                url: '',
                type: 'POST',
                data: formData,
                contentType: false,
                processData: false,
                success: function(response) {
                    uploadBtn.disabled = false;
                    uploadBtn.innerHTML = '<i class="ri-upload-2-line"></i> <span>อัพโหลด</span>';
                    
                    if (response.status === 'success') {
                        Swal.fire({
                            icon: 'success',
                            title: 'อัพโหลดสำเร็จ',
                            text: 'คัดลอกลิงก์ด้านล่าง:',
                            input: 'text',
                            inputValue: response.url,
                            showConfirmButton: true,
                            confirmButtonText: 'คัดลอก',
                            inputAttributes: {
                                readonly: true
                            },
                        }).then((result) => {
                            if (result.isConfirmed) {
                                navigator.clipboard.writeText(response.url);
                                Swal.fire('คัดลอกแล้ว!', '', 'success');
                            }
                        });
                        preview.classList.add('hidden');
                        imageInput.value = '';
                        uploadBtn.disabled = true;
                    } else {
                        Swal.fire('ข้อผิดพลาด', response.message, 'error');
                    }
                },
                error: function() {
                    uploadBtn.disabled = false;
                    uploadBtn.innerHTML = '<i class="ri-upload-2-line"></i> <span>อัพโหลด</span>';
                    Swal.fire('ข้อผิดพลาด', 'เกิดข้อผิดพลาดในการอัพโหลดรูปภาพ', 'error');
                }
            });
        });
    </script>
</body>
</html>
