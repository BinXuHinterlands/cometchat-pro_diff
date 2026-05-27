(function ($) {
    function LoginFormPlaceholder () {
        var $lwLoginForm = $('#LwForgotPasswordForm');
        var $emailInput = $lwLoginForm.find('input[name="lw_email_address"]');
        $emailInput.attr('placeholder', 'Enter Email Address');
    }

    function FaqAccordion () {
        $(document).ready(function(){
            $('.faq-content ul li').each(function(){
                var $this = $(this);
                var $h2 = $this.find('h2');
                var $downIcon = $h2.find('.icon-angle-down');
                var $content = $this.find('.accordion-content');
                $h2.on('click', function(){
                    $content.slideToggle();
                    
                    if ($downIcon.hasClass('active')) {
                        $downIcon.removeClass('active');
                    } else {
                        $downIcon.addClass('active');
                    }
                });
            });
        });
    }

    function ProfileFieldPlaceholder () {
        $(document).ready(function(){
            var $profileEditForm = $("#profile-edit-form");
            var $firstNameLegend = $profileEditForm.find(".field_first-name #field_1-1");
            var $preferedFirstNameLegend = $profileEditForm.find(".field_your-prefered-first-name #field_79-1");
            var $userNameLegend = $(".field_username #field_3-1");
            var $pronounsLegend = $profileEditForm.find(".field_your-pronouns #field_21-1");

            var firstNameHtml = '<div class="profil-tooltip">?<span class="profil-tooltiptext">This is your legal name as it appears on your ID. This will only show on your profile if you change who can see this.</span></div>';
            var preferedFirstNameHtml = '<div class="profil-tooltip">?<span class="profil-tooltiptext">By what name would you like us and / or the Livewire community to refer to you. This will only show on your profile if you change who can see this.</span></div>';
            var userNameHtml = '<div class="profil-tooltip">?<span class="profil-tooltiptext">For example when we’re talking with your parents, guardians or emergency contact.</span></div>';
            var pronounsHtml = '<div class="profil-tooltip">?<span class="profil-tooltiptext">For example when we’re talking with your parents, guardians or emergency contact.</span></div>';
            
            $(firstNameHtml).appendTo($firstNameLegend);
            $(preferedFirstNameHtml).appendTo($preferedFirstNameLegend);
            $userNameLegend.after($(userNameHtml));
            $(pronounsHtml).appendTo($pronounsLegend);
        });
    }

    function ProfileBadges () {
        var $myProfile = $(".my-profile");
        var $badges = $myProfile.find(".gamipress-buddypress-user-achievements .gamipress-buddypress-achievement");
        if ( $badges.length > 0 ) {
            $myProfile.find("#item-header-cover-image").addClass("has_badges");
        }else {
            $myProfile.find("#item-header-cover-image").removeClass("has_badges");
        }
    }

    function EditProfileOptionText () {
        var selectElement = $('.buddypress-wrap .bp-profile-wrapper select.bp-navs__dropdown');
        var optionElements = selectElement.find('option');
    
        optionElements.each(function() {
            if ($(this).text().trim() === 'Edit') {
                $(this).text('Edit Profile Info');
            }
        });
    }

    function PaginationTextReplace () {

        $(document).ajaxSuccess(function(event, xhr, settings) {
            if (settings.url.indexOf('admin-ajax.php') !== -1) {
                var formData = {};
                if (settings.data instanceof FormData) {
                    formData = settings.data;
                } else if (typeof settings.data === 'string') {
                    var params = settings.data.split('&');
                    params.forEach(function(param) {
                        var keyValue = param.split('=');
                        formData[decodeURIComponent(keyValue[0])] = decodeURIComponent(keyValue[1]);
                    });
                }
        
                var scope;
                if (formData.get) {
                    scope = formData.get('scope');
                } else {
                    scope = formData['scope'];
                }
        
                if ( scope === 'all' || scope === 'personal' ) {
                    xhr.done(function(responseData) {
                        if (responseData.hasOwnProperty('data') && responseData.data.hasOwnProperty('scopes')) {
                            var scopesData = responseData.data.scopes;
                            var allValue = scopesData.all;
                            var personalValue = scopesData.personal;
                            var allHtml = '<div class="viewing-all"><p>Viewing 1 - ' + allValue +  ' of ' + allValue + ' Stuff to Do</p></div>';
                            var personalHtml = '<div class="viewing-personal"><p>Viewing 1 - ' + personalValue + ' of ' + personalValue + ' Stuff to Do</p></div>';
                            if ( scope === 'all' && $(".screen-content .viewing-all").length === 0 ) {
                                $(".screen-content").append(allHtml);
                                $(".screen-content .viewing-personal").remove();
                            } else if ( scope === 'personal' && $(".screen-content .viewing-personal").length === 0 ) {
                                $(".screen-content").append(personalHtml);
                                $(".screen-content .viewing-all").remove();
                            } else {
                                return;
                            }
                        }
                    });
                }
            }
        });
    }

    

    function Online () {
        $(document).ready(function(){
            var $loggedIn = $("body").hasClass("is-logged-in");
            if ( $loggedIn ) {
                return;
            }
            var $onlineWidget = $("#bp_core_whos_online_widget-2");
            var HTML = '<div class="bb-online-login"><i class="lock"></i><a href="/wp-login.php">Join or login</a> to find out.</div>'
            $(HTML).appendTo($onlineWidget);
        })
    }

    function welcomeClose () {
        var $welcome = $(".lw-welcome-logged-out");
        var $close = $welcome.find(".lw-welcome-close");
        $close.on("click", function(){
            $welcome.css("display", "none");
        });
    }

    LoginFormPlaceholder ();
    FaqAccordion ();
    ProfileFieldPlaceholder ();
    ProfileBadges ();
    EditProfileOptionText ();
    PaginationTextReplace ();
    Online ();
    welcomeClose ();
})(jQuery);