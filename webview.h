#ifndef WEBVIEW_H
#define WEBVIEW_H

/* FIXME: Remove with keepExtensionLoaded once the Linux shared extension is linked
 * with -z nodelete. Zig build support: https://codeberg.org/ziglang/zig/pulls/37196 */
#if defined(__linux__)
# ifndef _GNU_SOURCE
#  define _GNU_SOURCE
# endif
# include <dlfcn.h>
#endif

#include "phpz.h"
#include "webview_arginfo.h"

#endif
