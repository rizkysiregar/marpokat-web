---
title: Privacy Policy
description: What Marpokat stores about you and your users, why, and who else handles it.
updated: 23 November 2026
lead: "Marpokat is a chat service that apps add to their own product. There are two groups of people in it, and we treat their data differently, so this page does too."
---

<!--
DRAFT. This describes what the software actually does (it was written from the code), but it has not been reviewed by a
lawyer, and it does not name a legal entity, a country or retention periods because those are decisions for the
people who run the service. Review it before opening sign up to the public.
-->

## 1. You, the person with a Marpokat account

You are the developer who signs up to this website to create projects. We keep:

- your **name** and **e-mail address**, to run your account and to write to you about it;
- your **password**, only as a one-way hash (argon2id): we cannot read it;
- the **sessions** you are signed in with: when, from which address and browser. You see them on your account page;
- a **log of security events** of your account (sign ins, password changes, key rotations), with the address they came from. You see it on your account page too;
- your **projects**: names, public API keys, settings. The API secret and the push credentials you give us are stored **encrypted**, and the secret is shown to you only once.

We use this to provide the service, to keep it secure (for example to refuse an address that keeps guessing passwords), and to send the e-mails you ask for or that the account needs: confirming your address, resetting a password, telling you the password was changed.

## 2. The people who use your app

When you use Marpokat in your app, the people who chat in your app are **your** users, not ours. We process their data **on your behalf**, to deliver their conversations, and for no other purpose. That data is:

- the **name, picture address and id** your backend gives us for each user;
- their **messages**, **reactions**, replies, the **photos, videos and files** they send, and who read what;
- their **push tokens**, so that their phones can be notified.

**You** decide who may talk to whom, you are responsible for telling your users what happens to their data, and you need a legal basis for it. We do not read the content of conversations. Access is limited to what is needed to run, secure and support the service, or to obey the law.

Conversations are not end-to-end encrypted: the service can technically read them, which is how it can store, sync and notify. Do not use Marpokat for information that needs end-to-end encryption.

## 3. Cookies and what your browser keeps

- One **session cookie** (encrypted, kept only for your sign in) and one **security cookie** that protects forms. Both are necessary: without them you cannot sign in.
- The **light or dark mode** you choose is kept in your browser's storage, nowhere else.
- We run **no advertising and no analytics** on this website. When Cloudflare protects a page, it may set its own technical cookie to tell people from robots.

## 4. Who else handles data

- **Cloudflare** carries the traffic between you and us, and runs the robot check (Turnstile) on sign up and password reset forms.
- **Google**: Firebase Cloud Messaging delivers push notifications to phones, using the key you gave us for your own Firebase project; and e-mail from us is sent through Google's mail service.
- The service runs on **servers we operate**. Files are kept in our own object storage.

We do not sell data, and we do not share it for advertising.

## 5. How long we keep it

An account and its projects are kept while the account exists. Conversations are kept until your app deletes them (a deleted message loses its content at once, and its files are removed about a day later). Operational logs are kept only for as long as needed to run and secure the service. When you ask us to delete your account, we delete the account, its projects and what belongs to them; backups age out on their normal schedule.

## 6. Your rights

You can ask to see, correct or delete what we hold about your account, and to export it. You can change your name and password and end your other sessions yourself, on your account page. To delete your account or a project's data, contact the people who run this service. Their address is in the e-mails we send you.

If you are a person who uses someone's app that runs on Marpokat, ask **that app** first: it decides what is done with your data and can act on it.

## 7. Security

Passwords are hashed, secrets and push credentials are encrypted, connections use HTTPS, and sensitive actions (a new API secret, push credentials, switching a project off) ask for your password again. No system is perfectly safe; if something happens that affects your data, we will tell you.

## 8. Changes

When this page changes in a way that matters, we say so on the website or by e-mail. The date at the top is the date of the last change.
