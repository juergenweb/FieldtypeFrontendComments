# FrontendComments
[![License: MIT](https://img.shields.io/badge/License-MIT-blue.svg)](https://opensource.org/licenses/MIT)
[![ProcessWire 3](https://img.shields.io/badge/ProcessWire-3.x-orange.svg)](https://github.com/processwire/processwire)

![alt text](https://github.com/juergenweb/FrontendComments/blob/main/images/frameworks.jpg?raw=true)

Processwire Fieldtype/Inputfield to add and manage comments on your site based on the FrontendForms module.

This module is in Beta stage - so please use it with care!

## Requirements
* PHP>=8.0.0
* ProcessWire>=3.0.181
* FrontendForms>=3.0.2
* GD-Library installed (optional - only needed if you want to use an image-based CAPTCHA)
* LazyCron enabled for sending mails

## Highlights / Features
* Easy integration: Only 1 line of code inside a template is necessary to render the comments + form on the frontend
* Possibility to use multiple comment fields in one template
* Easy to overwrite global module settings inside the template (possibility to use one comment field with different configuration settings in different templates)
* Enable/disable star rating
* Enable/disable rating of comments (like/dislike)
* Add an additional website field to the comment form if needed
* Offer commenters the receiving of notification emails if a new reply has been posted
* Queuing the sending of notification emails instead of sending all at once (preventing performance issues by sending too many emails at once)
* Reply forms will only be loaded via AJAX on demand (by clicking on the reply link) -> faster loading time of the page
* Option to use HTML email templates for sending mails (provided by FrontendForms)
* Enable/disable the sending of notification emails to a commenter if the status of a comment has been changed to "approved" or "SPAM" by a moderator
* Automatic reminder email to the moderator(s) if a comment is still waiting for approval after a configurable number of days (each comment is reminded about only once)
* Moderators can write feedback directly to a comment (e.g. to react to positive or negative comments)
* Adding a link to an internal or external page containing the community guidelines
* Changing the status of a comment via remote link inside an email to "approved" or "spam"
* Mapping of fields of the user template to form values (e.g. name, user image, homepage URL, email address)
* No dependencies (except FrontendForms)
* Supports pagination of comments on the frontend
* Support for UiKit 3, Pico 2, Bulma 1 and Bootstrap 5 CSS framework out of the box
* Changing markup via Hook
* Overriding the default comment template of any theme (including "no framework") with your own template file, without touching the module's own files
* Support for RockLanguage

## Live examples
* [http://www.schulfreund.at](https://www.schulfreund.at/nachhilfekurse/chemie-nachhilfe/)
* [https://www.mannikocht.com/](https://www.mannikocht.com/kontakt/)

## Table of contents
* [Configurations](#configurations)
* [Is this a copy of the Comments Fieldtype by Ryan?](#is-this-a-copy-of-the-comments-fieldtype-by-ryan)
* [Installation and Quick-start guide](#installation-and-quick-start-guide)
* [Elements of a comment](#elements-of-a-comment)
* [Editing comments in the backend](#editing-comments-in-the-backend)
* [Different status of a comment](#different-status-of-a-comment)
* [Various methods that can be used](#various-methods)
* [Queuing notification emails](#queuing-notification-emails)
* [What happens if a comment, which has replies, will be declared as SPAM later on?](#special-case-what-happens-if-a-comment-which-has-replies-will-be-declared-as-spam)
* [Locking visitors to vote (up-vote or down-vote) for a comment](#locking-visitors-to-vote-up-vote-or-down-vote-for-a-comment)
* [Hooking to change markup](#hooking-to-change-markup)
* [Overriding template files](#overriding-template-files)
* [Overwriting CSS styles with your custom values](#overwriting-css-styles-with-your-custom-values)
* [Adding CSS and JS files manually to the website](#adding-css-and-js-files-manually-to-the-website)
* [Comments manager](#comments-manager)
* [Credits](#credits)
  

## Configurations
After you have installed the module, you need to set at least 1 moderator email address to which the mails should be sent when a new comment is posted. You can enter this email address manually or you can select a user with editing rights. All other configuration options are optional.

The information about the individual configuration settings can be found right next to the corresponding configuration field.

## Is this a copy of the Comments Fieldtype by Ryan?
No, it's not. This module runs on its own codebase and has not been copied from Ryan's module. I just looked at the features he offers in his module to get an idea of what might be useful. This module offers many more configuration settings and features than the original module, so it is not a copy.

## Installation and Quick-start guide
1. First of all, you need to download and install the FrontendForms module from the [module directory](https://processwire.com/modules/frontend-forms/) if you have not installed it.
2. After that, download and extract this module and put the folder inside site/modules. Be aware that the folder name must be FieldtypeFrontendComments and not FieldtypeFrontendComments-main or FieldtypeFrontendComments-master. GitHub adds this suffix by default, so make sure to remove it before you put the folder inside the modules folder. Alternatively you can install this module via the ProcessWire modules directory (recommended).
3. Login to your admin area and refresh all modules.
4. Find this module and install it.
5. Then you need to create your first comment field and name it e.g. "comments".
6. Once you've created this comment field, you can change some configuration settings in the "Details" tab of the field, if necessary. The only value that needs to be entered is the email address of at least one moderator. This is mandatory.
7. As the next step, add this field to a template.
8. The JavaScript and CSS files for the frontend will be added automatically - you don't have to take care of that yourself.
9. To output the comment form and the comment list on the frontend, you have to add e.g. "*echo $page->comments->render()*" to the frontend template ("comments" is the name of your comment field in this case). Take a look at the following output methods.

### Simple direct output with "echo"
If you want to use the global settings you only need to use the render() method. In this case, the comments field name is "mycomments". Please replace it with your comment field name.

```php
echo $page->mycomments->render();
```
### Simple indirect output with "echo"
If you do not want to output the comments directly via "echo" method, you can put it inside a variable and output it later on.

```php
$comments = $page->mycomments;
...
...
echo $comments->render();
```
### Indirect output, including the change of some parameters

This type of output is necessary if you want to override some global settings before you output the markup.

This can be the case if you want to use a comment field in different templates with different settings.


```php
$comments = $page->mycomments;
$comments->setReplyDepth(0); // use another reply depth than in the global field settings
echo $comments->render();
```

A lot of information on how to override settings can be found on the configuration page of a comment field. The example *setReplyDepth()* shown above is just one example of many.

Here is an example with a lot of overwritten configuration settings:

```php
$comments = $page->mycomments; // get your comment field inside a template
    
// make your changes by using the public methods
$comments->setModeration(2);
$comments->setLoginRequired(true);
$comments->showWebsiteField(false);
$comments->setEmailTemplate("template_4.html");
$comments->setModerationEmail("email1@mydomain.com,email2@mydomain.com");
$comments->setReplyNotification(2);
$comments->setStatusChangeNotification(["1","2"]);
$comments->setFormHeadlineTag("h1");
$comments->showStarRating(2);
$comments->disableTooltip(false);
$comments->hideCharacterCounter(true);
$comments->setPrivacyType(1);
$comments->setListHeadlineTag("h1");
$comments->setReplyDepth(1);
$comments->sortNewestToOldest(true);
$comments->showVoting(false);
$comments->setDateFormat(0);
$comments->setCaptchaType("none");
$comments->setPaginationNumber(10);
$comments->setPaginationAlignment("right");
$comments->setSenderName("ProcessWire");
$comments->setListHeadlineText("My comment list headline");
$comments->setFormHeadlineText("My form headline");
$comments->showFormAfterComments(false);

// output the comments
echo $comments->render();
```

Each of these above methods is explained alongside the corresponding global settings field in the module configuration, so I won't go much more into detail.

## Elements of a comment

Each comment consists of different parts. Some of them are permanent and some of them can be enabled/disabled. Take a look at the following.

![alt text](https://github.com/juergenweb/FrontendComments/blob/main/images/comment-parts.png?raw=true)

## Editing comments in the backend

After you have added a FrontendComments field to a template, you will find a new tab called "*Comments*" on each edit page which contains this field.

![alt text](https://github.com/juergenweb/FrontendComments/blob/main/images/backend-comments-tab.png?raw=true)

After clicking on a comment, the edit form opens and you can, for example, change the status of a comment or write a feedback.

![alt text](https://github.com/juergenweb/FrontendComments/blob/main/images/open-comment.png?raw=true)

I have only integrated some of the fields (not all) that I think are useful for editing later.

## Different status of a comment

You can choose between 4 different statuses for a comment:

1. waiting for approval: comment will not be displayed on the frontend and must be changed to "approved" by a moderator; status value is 0
2. approved: comment will be displayed on the frontend; status value is 1
3. spam: comment will not be displayed on the frontend and will be deleted after a specific time automatically (if set); status value is 2
4. featured: same as approved, but is declared as very important. Could be used to generate a list containing only specific comments (e.g. a "Our customers say..." list); status value is 4

## Various methods


| Method  | Description | 
| ------------- | ------------- |
| [getAllFeaturedComments()](#getallfeaturedcomments)  | Get all featured comments of all comment fields sitewide  |

### getAllFeaturedComments()

This static method returns all featured comments sitewide as a WireArray of raw, unrendered comment data (one associative array per comment, with the database column names as keys, e.g. `author`, `email`, `data` for the comment text, `created`, `stars`). It does not return ready-to-use markup, so it cannot simply be echoed - loop through it and build your own markup instead.

You can use it to build, for example, an "Our customers say..." list.

```php
$featured = FieldtypeFrontendComments::getAllFeaturedComments();
foreach ($featured as $comment) {
    echo '<blockquote>' . $sanitizer->entities($comment['data']) . '</blockquote>';
    echo '<cite>' . $sanitizer->entities($comment['author']) . '</cite>';
}
```
If you want to limit the number of the comments, you can add the number as a parameter inside the parenthesis.

```php
$featured = FieldtypeFrontendComments::getAllFeaturedComments(5); // limits the result to 5 comments
```

Just to mention: This method is only necessary if you are using FrontendComments on more than 1 page, because it takes all featured comments from all pages and all fields. If you are using only 1 field on 1 page, you can use the find() method in combination with the "status" selector instead, which returns matching FrontendComment objects rather than raw rows.

```php
$featuredOnThisPage = $pages->get(11)->comments->find('status=4'); // "11" is the id of the page, "comments" is the name of the comment field, "4" is the status value for featured comments
foreach ($featuredOnThisPage as $comment) {
    echo '<blockquote>' . $sanitizer->entities($comment->text) . '</blockquote>';
}
```
## Queuing notification emails
This module offers commenters the option to be notified whenever a new reply to their comments or other comments has been posted. This can result in a very large number of notification emails every time a comment is posted, especially if your website has high comment activity.

Sending a lot of emails at once affects server performance. Since the sending process is triggered when a page is loaded via LazyCron, this can increase the load time of a page.

To prevent such issues by sending a large amount of mails at once, all notification emails will be sent in smaller groups of 20 mails per batch. The LazyCron interval is set to 2 minutes. 20 mails every 2 minutes should be a good ratio between batch size and time.

Just to mention: This only applies to notification emails for commenters, not for moderators. Moderators will get the notification email about a new comment immediately, so they can react just in time (e.g. approve the comment or mark it as SPAM).

## Special case: What happens if a comment, which has replies, will be declared as SPAM
By default, all comments that are declared as SPAM are no longer visible in the frontend and will be deleted after a certain number of days if this has been set in the module configuration. That's fine, as long as the comment doesn't have any replies.

If a comment contains replies and is declared as SPAM later on, then all replies to this comment would be deleted too. This is not really desirable, as many comments would suddenly no longer be visible (even comments with content that does not violate the comment guidelines). This can cause commenters to feel frustrated because their comment has disappeared from the page.

To prevent this scenario, comments which have children cannot be marked as SPAM.
You don't have to worry about whether a comment already has replies or not if you declare a comment as "SPAM" - this will be automatically checked before saving. If replies already exist, you will get a warning message that this comment has children and cannot be set to SPAM until you delete all children manually first.
If you are not satisfied with the text of this comment, you can change it to something else in the backend.

## Locking visitors to vote (up-vote or down-vote) for a comment
This module offers the possibility to activate upvotes and downvotes for comments. In the input field configuration, you can specify the period after which a user is allowed to vote again.

The identification of a user is done by checking their IP address and browser fingerprint. It's not really a 100% safe way to identify a user, but it's good enough for this purpose.

If a user tries to vote again within this period, they will receive a notification that voting is not allowed yet, because they have already voted within the given time frame (take a look at the image below, where UiKit3 markup is used to render comments).

![alt text](https://github.com/juergenweb/FrontendComments/blob/main/images/vote-blocked.png?raw=true)

## Hooking to change markup

If you want to change the markup of some elements globally, you can use Hooks to add or remove, for example, classes of elements. To change the markup globally, you need to add the Hooks to your *site/init.php* file.

Example to add a custom CSS class to the email inputfield of the form (add this code to the site/init.php file):

```php
$wire->addHookAfter('FrontendCommentForm::getEmailField', function(HookEvent $event) {
        $emailField = $event->return;
        $emailField->setAttribute('class', 'myclass');
        $event->return = $emailField;
    });
```

Take a look at the FrontendCommentForm.php class file to see which methods are hookable. In this case every element of the form has its own hookable function. Here are some examples of the hookable functions you will find there: getAuthorField(), getWebsiteField(), getCommentField(), and more.

## Overriding template files

Every part of the visual output (a single comment, the comment list, the pagination, etc.) is rendered from PHP template files, either the ones bundled with the module (in the module's own *templates/* folder for the default, no-framework output, or under *frameworks/{Theme}/templates/* when a CSS framework is selected, e.g. *frameworks/Bootstrap5/templates/*) or - if present - a matching file you provide yourself.

You don't need to touch or copy any of the module's own files to customize the markup. Instead, place your own version of the template file at:

```
site/assets/FrontendComments/templates/{Theme}/{filename}
```

`{Theme}` is the name of the currently active theme, e.g. `Bootstrap5`, `Bulma1`, `Pico2` or `Uikit3`. If no CSS framework is selected in the module configuration, the theme name is `None`. `{filename}` is the exact filename of the template you want to override, e.g. `comment.php`.

Example: to override the markup of a single comment when no CSS framework is selected, copy the module's own *templates/comment.php* to:

```
site/assets/FrontendComments/templates/None/comment.php
```

and adapt it to your needs. As soon as this file exists, it is used automatically instead of the module's default file - and it is not touched by module updates, since it lives entirely under site/assets/.

## Overwriting CSS styles with your custom values

Sometimes you need to style some comment elements with your own styles (e.g. change the color of an element).

By default, all CSS files for comments are inserted directly before the closing head tag. In this case, it's not possible to add another CSS file with your custom values in the head section afterwards.

To overwrite the values of the embedded files afterwards, you have 2 possibilities:

1. Disable automatic embedding of CSS files and add them manually to the template. In this case, you can select the position of the files in the header area and then add additional CSS files. This makes it possible to overwrite previously set values. Check out the explanation for *Adding CSS and JS files manually to the website*.
2. Add your custom CSS file to the body section instead of the head section

## Adding CSS and JS files manually to the website

By default, CSS and JS files are automatically added to the template file. CSS files are added before the closing head tag, and JS files are added before the closing body tag. This is fine in most cases.

If you want to change the location of the files in the header or body section, you must first disable embedding these files in the field configuration or directly in the template using the *removeJS()* and/or *removeCSS()* methods. Take a look at the module configuration next to the configuration settings fields for disabling embedding these files.

If you have disabled automatic embedding of these files, you can manually add them to your template using the following lines of code:

```php
echo FieldtypeFrontendComments::renderCSSFiles();
```
In this case, all CSS files will be embedded, but you have the option to prevent the CSS files for the star ratings from being embedded if you do not use a star rating by simply adding *false* as a parameter to the method:

```php
echo FieldtypeFrontendComments::renderCSSFiles(false); // false prevents the embedding of the star rating CSS file
```

You can do the same with the JavaScript files:

```php
echo FieldtypeFrontendComments::renderJSFiles(); // render all JS files
```

```php
echo FieldtypeFrontendComments::renderJSFiles(false); // exclude the JS files for the star rating
```

## Comments manager

The comment manager is an additional module that is not installed by default, so you will need to install it manually. The big advantage is that this module paginates all comments, thereby reducing loading time.

The other major advantage is that you can edit many more values of a comment than with inline editing of comments within a page template.

It is recommended to use the comment manager instead of editing comments inline.

By default, every user with page-edit permission can edit comments inside the FrontendCommentsManager, but you can create your own permission and select this new permission inside the module configuration. Afterwards, only users who have this permission can edit the comments (except superusers, who are always allowed to edit them).

After installing the module, you will find a new entry under "Settings". Click on the new entry to be redirected to the comment manager dashboard.

## Credits

The star rating widget on the frontend is built on [star-rating.js](https://github.com/pryley/star-rating.js) by pryley (MIT License), and its star icons are from [Font Awesome Free](https://fontawesome.com/) (CC BY 4.0). See [THIRD-PARTY-LICENSES.md](THIRD-PARTY-LICENSES.md) for the full license texts.
