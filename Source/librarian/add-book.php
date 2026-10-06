	<?php 
		 session_start();
		if (!isset($_SESSION["username"])) {
            ?>
                <script type="text/javascript">
                    window.location="login.php";
                </script>
            <?php
        }
        include 'inc/header.php';
        include 'inc/connection.php';
	 ?>
			
	<!--dashboard area-->
	<div class="dashboard-content">
		<div class="dashboard-header">
			<div class="container">
				<div class="row">
					<div class="col-md-6">
						<div class="left">
							<p><span>dashboard</span>Control panel</p>
						</div>
					</div>
					<div class="col-md-6">
						<div class="right text-right">
							<a href="dashboard.php"><i class="fas fa-home"></i>home</a>
							<span class="disabled">add book</span>
						</div>
					</div>
				</div>
				<div class="bstore">
					<form action="" method="post" enctype="multipart/form-data">
                        <table class="table table-bordered">
                            <tr>
                                <td>
                                   <input type="text" class="form-control" name="booksname" placeholder="Books name" required=""> 
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    Books image
                                    <input type="file" class="form-control" name="f1" required="">
                                </td>
                            </tr>
                             <tr>
                                <td>
                                    Books file
                                    <input type="file" class="form-control" name="file" required="">
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <input type="text" class="form-control" name="bauthorname" placeholder="Books author name" required="">
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <input type="text" class="form-control" name="bpubname" placeholder="Books publication name" required="">
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <input type="text" class="form-control" name="bpurcdate" placeholder="Books purchase date" required="">
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <input type="text" class="form-control" name="bprice" placeholder="Books price" required="">
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <input type="text" class="form-control" name="bquantity" placeholder="Books quantity" required="">
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <input type="text" class="form-control" name="bavailability" placeholder="Books availability" required="">
                                </td>
                            </tr>
                        </table>
                        <div class="submit mt-20">
                        	<input type="submit" name="submit" class="btn btn-info submit" value="Add Book">
                        </div>
                	</form>
				</div>				
			</div>					
		</div>
	</div>

        <?php

            if (isset($_POST["submit"])) {

                // Uploads are validated: extension whitelist + real MIME type.
                $imagepath = lms_upload_file('f1', 'books-image', lms_allowed_image_types());
                $filepath  = lms_upload_file('file', 'books-file', lms_allowed_book_types());

                if ($imagepath === null || $filepath === null) {
                    ?>
                        <div class="alert alert-danger col-lg-6 col-lg-push-3">
                            <strong style="color:#333">Upload refused!</strong>
                            <span style="color: red;font-weight: bold; ">Books image must be JPG/JPEG/PNG/GIF/WEBP and books file must be PDF/EPUB.</span>
                        </div>
                    <?php
                } else {
                 $lib = lms_current_librarian();
                 $pdate = null;
                 $trim  = trim($_POST['bpurcdate']);
                 if ($trim !== '') {
                     $ts = strtotime($trim);              // accepts d/m/y, d-m-Y, ...
                     if ($ts !== false) {
                         $pdate = date('Y-m-d', $ts);
                     }
                 }

                 q(
                    "insert into books (title, author, publication, purchase_date, price, quantity, available, image_path, file_path, librarian_id, created_at)
                     values (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, now())",
                     array($_POST['booksname'], $_POST['bauthorname'], $_POST['bpubname'], $pdate, (float) $_POST['bprice'], max(0, (int) $_POST['bquantity']), max(0, (int) $_POST['bavailability']), $imagepath, $filepath, $lib ? $lib['id'] : null)
                 );
                }

            }
        ?>
			
	<?php 
		include 'inc/footer.php';
	 ?>