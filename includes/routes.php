<?php

function elearn_slugify(string $value): string {
  $value = trim($value);
  if ($value === "") return "";

  $value = iconv("UTF-8", "ASCII//TRANSLIT//IGNORE", $value);
  if (!is_string($value)) $value = "";
  $value = strtolower($value);
  $value = preg_replace("/[^a-z0-9]+/", "-", $value) ?? "";
  $value = trim($value, "-");

  return $value !== "" ? $value : "item";
}

function elearn_course_href(array $course): string {
  $id = (int)($course["id"] ?? 0);
  if ($id <= 0) return "/e-learn/courses";

  $slug = elearn_slugify((string)($course["title"] ?? "course"));
  return "/e-learn/courses/" . $id . "-" . $slug;
}

function elearn_extract_course_id(?string $path): int {
  if (!is_string($path) || $path === "") return 0;

  if (preg_match("#/e-learn/courses/([0-9]+)(?:-[a-z0-9-]+)?/?$#i", $path, $m)) {
    return (int)$m[1];
  }

  return 0;
}

function elearn_extract_course_slug(?string $path): string {
  if (!is_string($path) || $path === "") return "";

  if (preg_match("#/e-learn/courses/([a-z][a-z0-9-]*)/?$#i", $path, $m)) {
    return strtolower($m[1]);
  }

  return "";
}

function elearn_category_href(string $name): string {
  $slug = elearn_slugify($name);
  return "/e-learn/categories/" . $slug;
}


