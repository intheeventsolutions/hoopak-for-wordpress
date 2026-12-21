=== {{productName}} Australian Business Chatbot ===
Contributors: hoopak
Tags: chatbot, ai chatbot, faq, customer support, australia
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: {{version}}
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Answer your customers' common questions on your website, day or night. A simple chatbot for Australian small businesses, by {{productName}}.

== Description ==

{{productName}} is a chatbot for small Australian businesses, such as hairdressers, tradespeople and personal services. It answers your customers' common questions from the information you give it, such as your services, prices and opening hours. When it can't answer, it says so and emails the question to you.

This plugin adds your {{productName}} chatbot to your WordPress website. There is no code to copy.

* Paste your chat link, save, and the chat button shows on your website.
* Turn it off at any time, or hide it on the pages you choose, such as your checkout.
* Change its colour, position and answers in {{productName}}. They update on your website by themselves.
* It works out your hours for public holidays in your state or territory.

= You need a {{productName}} account =

The plugin is free. The chatbot itself is a paid service with a free trial. See [how it works]({{marketingUrl}}) and [pricing]({{pricingUrl}}).

== External services ==

This plugin connects your website to {{productName}}, the service that runs the chatbot. The plugin does nothing until you save a chat link.

* **On your website:** each page that shows the chatbot loads a script from {{appOrigin}}, which asks {{productName}} whether your chatbot is live and how its button looks. {{productName}} receives the visitor's IP address, browser details and your website's address. When a visitor opens the chat, what they type is sent to {{productName}} to answer it, and a cookie with a random id keeps their conversation.
* **When you save the settings:** your website asks {{appOrigin}} whether your chatbot is live, and sends only your chatbot's public id.

{{productName}}'s [terms of service]({{termsUrl}}) and [privacy policy]({{privacyUrl}}).

== Installation ==

1. In WordPress, go to Plugins, add a new plugin, and search for {{productName}} Australian Business Chatbot. Install and activate it.
2. Go to Settings, then Business Chatbot.
3. In {{productName}}, open {{shareScreen}} and press {{copyLinkLabel}}.
4. Paste the link in WordPress and save.

== Frequently Asked Questions ==

= Why can't I see the chat button? =

Check that your chatbot is published in {{productName}}, and that the page isn't in your list of pages to hide it on. If you use a caching plugin, clear its cache. If your caching plugin combines or delays scripts, leave out {{appOrigin}}/widget.js.

= How do I change its colour, position or answers? =

In {{productName}}. The changes show on your website without saving here again.

= Does it work with Elementor and other page builders? =

Yes. It adds the chatbot to the whole website, so it doesn't depend on your theme or page builder.

= Does it work on WordPress.com? =

Yes, on plans that allow plugins. On other plans, share your chat link instead.

= I already pasted the website code. Do I need this plugin? =

No. If you'd like to use the plugin, remove the code you pasted first.

= How do I remove it? =

Deactivate the plugin and the chatbot goes. Delete it and its settings go too. This doesn't close your {{productName}} account.

== Screenshots ==

1. The chatbot on a website.
2. The settings page.

== Changelog ==

= 1.0.0 =
* First release.
