# stub only for php build system
.PHONY: webview-force clean-webview

all: $(WEBVIEW_TARGET)
build-modules: $(WEBVIEW_TARGET)
PHP_TEST_SHARED_EXTENSIONS += $(WEBVIEW_TEST_FLAGS)

$(WEBVIEW_TARGET): webview-force
	cd "$(WEBVIEW_SOURCE_DIR)" && "$(ZIG)" build \
		-Dshared=$(WEBVIEW_SHARED) \
		-Dphp-include-dir="$(WEBVIEW_PHP_INCLUDE_DIR)" \
		$(if $(WEBVIEW_PHP_BUILD_FLAG),"$(WEBVIEW_PHP_BUILD_FLAG)") \
		$(WEBVIEW_ZIG_FLAGS) $(WEBVIEW_WEBKIT_FLAG)
	$(mkinstalldirs) "$(@D)"
	if test "$(WEBVIEW_ZIG_OUTPUT)" != "$@"; then cp "$(WEBVIEW_ZIG_OUTPUT)" "$@"; fi

clean: clean-webview
clean-webview:
	rm -f "$(WEBVIEW_TARGET)"
