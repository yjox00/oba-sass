<?php
// Make the legacy global classes available in the WebTV\Subs namespace.
// This silences IDE warnings and lets namespaced code reference them cleanly.

if (class_exists('WebTV_Sub_Validator') && !class_exists('WebTV\\Subs\\Validator')) {
  class_alias('WebTV_Sub_Validator', 'WebTV\\Subs\\Validator');
}
if (class_exists('WebTV_Sub_Settings') && !class_exists('WebTV\\Subs\\Settings')) {
  class_alias('WebTV_Sub_Settings', 'WebTV\\Subs\\Settings');
}
if (class_exists('WebTV_Sub_Mailer') && !class_exists('WebTV\\Subs\\Mailer')) {
  class_alias('WebTV_Sub_Mailer', 'WebTV\\Subs\\Mailer');
}
