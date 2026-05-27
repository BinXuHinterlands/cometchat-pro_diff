<?php
/*
Template Name: Cometchat Template
*/
?>

<html>
<head>
    <script defer src="https://widget-js.cometchat.io/v3/cometchatwidget.js"></script>
    <style>
        #content {
            padding-left:0;
            padding-right:0;
        }
        #content .container {
            margin:0;
            max-width:none;
        }
    </style>
</head>
<body>
    <?php 
    get_header();
    ?>
    <div id="cometchat">
	</div>
    <script>
    window.addEventListener('DOMContentLoaded', (event) => {
        const uid = "<?php echo get_current_user_id(); ?>";
        CometChatWidget.init({
            "appID": "2420365c5054bcab",
            "appRegion": "US",
            "authKey": "578347ad7aa6361c4c841afb4035aaf8c8bec0d5"
        }).then(response => {
            console.log("Initialization completed successfully");
            CometChatWidget.login({
                "uid": uid
            }).then(response => {
				const mode = "<?php echo get_query_var('mode'); ?>";
				let settingsJson ={
                    "widgetID": "07c981b3-b87b-4d8f-9e2d-bcdb92c698cf",
                    "height": "85vh",
                    "defaultID": '',
                    "defaultType": 'user',
                    "target": "#cometchat",
                };
				if(mode==="1"){
					settingsJson = {...settingsJson,alignment:'left'}
				};
                CometChatWidget.launch(settingsJson);
            }, error => {
                console.log("User login failed with error:", error);
            });
        }, error => {
            console.log("Initialization failed with error:", error);
        });
    });
    </script>
    <?php
get_footer(); // This function includes the footer.php file of your theme.
?>
</body>
</html>