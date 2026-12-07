# stub only for php build system
PHP_ARG_ENABLE([webview],
  [whether to enable webview support],
  [AS_HELP_STRING([--enable-webview],
    [Enable webview support])],
  [no])

PHP_ARG_WITH([webkitgtk],
  [for WebKitGTK API version],
  [AS_HELP_STRING([--with-webkitgtk=VERSION],
    [Linux WebKitGTK API: 6.0, 4.1, or 4.0 (default: 6.0)])],
  [6.0],
  [no])

AS_VAR_IF([PHP_WEBVIEW], [no],, [
  AC_PATH_PROG([ZIG], [zig], [no])
  AS_VAR_IF([ZIG], [no], [
    AC_MSG_ERROR([zig is required to build webview])
  ])

  AC_ARG_VAR([WEBVIEW_ZIG_FLAGS], [Extra zig build arguments (default: -Doptimize=ReleaseSafe)])

  ext_srcdir=PHP_EXT_SRCDIR(webview)
  ext_builddir=PHP_EXT_BUILDDIR(webview)
  WEBVIEW_SOURCE_DIR="$ext_srcdir"
  WEBVIEW_BUILD_DIR="$abs_builddir/$ext_builddir"
  AS_VAR_IF([ext_builddir], [.], [
    WEBVIEW_PHP_INCLUDE_DIR="$phpincludedir"
  ], [
    WEBVIEW_PHP_INCLUDE_DIR="$abs_srcdir"
    AS_IF([test "$abs_srcdir" != "$abs_builddir"], [
      WEBVIEW_PHP_BUILD_FLAG="-Dphp-build-dir=$abs_builddir"
    ])
  ])
  : ${WEBVIEW_ZIG_FLAGS=-Doptimize=ReleaseSafe}

  AS_CASE([$host_os],
    [linux*], [
      PKG_PROG_PKG_CONFIG
      AS_CASE([$PHP_WEBKITGTK],
        [6.0], [PKG_CHECK_MODULES([WEBVIEW_GTK4], [gtk4 webkitgtk-6.0])
                WEBVIEW_LIBS="$WEBVIEW_GTK4_LIBS"],
        [4.1], [PKG_CHECK_MODULES([WEBVIEW_GTK41], [gtk+-3.0 webkit2gtk-4.1])
                WEBVIEW_LIBS="$WEBVIEW_GTK41_LIBS"],
        [4.0], [PKG_CHECK_MODULES([WEBVIEW_GTK40], [gtk+-3.0 webkit2gtk-4.0])
                WEBVIEW_LIBS="$WEBVIEW_GTK40_LIBS"],
        [AC_MSG_ERROR([invalid WebKitGTK API: $PHP_WEBKITGTK])])
      WEBVIEW_WEBKIT_FLAG="-Dwebkitgtk=$PHP_WEBKITGTK"
    ],
    [darwin*], [],
    [AC_MSG_ERROR([unsupported webview platform: $host_os])])

  AC_DEFINE([HAVE_WEBVIEW], [1],
    [Define to 1 if the PHP extension 'webview' is available.])

  AS_VAR_IF([ext_shared], [yes], [
    WEBVIEW_SHARED=true
    WEBVIEW_TARGET="$abs_builddir/modules/webview.so"
    WEBVIEW_ZIG_OUTPUT="$WEBVIEW_SOURCE_DIR/modules/webview.so"
    WEBVIEW_TEST_FLAGS="-d extension=$WEBVIEW_TARGET"
    install_modules=install-modules
  ], [
    WEBVIEW_SHARED=false
    WEBVIEW_TARGET="$WEBVIEW_BUILD_DIR/libwebview.a"
    WEBVIEW_ZIG_OUTPUT="$WEBVIEW_SOURCE_DIR/zig-out/lib/libwebview.a"
    PHP_NEW_EXTENSION([webview], [], [no])
    PHP_GLOBAL_OBJS="$PHP_GLOBAL_OBJS $WEBVIEW_TARGET"
    AS_CASE([$host_os],
      [linux*], [
        PHP_EVAL_LIBLINE([$WEBVIEW_LIBS])
        PHP_ADD_LIBRARY([dl])
        PHP_ADD_LIBRARY([c++])
      ],
      [darwin*], [
        PHP_ADD_FRAMEWORK([WebKit])
        PHP_ADD_LIBRARY([c++])
      ])
  ])

  PHP_SUBST([ZIG])
  PHP_SUBST([WEBVIEW_SOURCE_DIR])
  PHP_SUBST([WEBVIEW_PHP_INCLUDE_DIR])
  PHP_SUBST([WEBVIEW_PHP_BUILD_FLAG])
  PHP_SUBST([WEBVIEW_ZIG_FLAGS])
  PHP_SUBST([WEBVIEW_BUILD_DIR])
  PHP_SUBST([WEBVIEW_SHARED])
  PHP_SUBST([WEBVIEW_TARGET])
  PHP_SUBST([WEBVIEW_ZIG_OUTPUT])
  PHP_SUBST([WEBVIEW_TEST_FLAGS])
  PHP_SUBST([WEBVIEW_WEBKIT_FLAG])
  PHP_ADD_MAKEFILE_FRAGMENT
])
