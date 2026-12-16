import { useEffect, useRef, useState } from "react";
import { useTranslation } from "react-i18next";
import { LuChevronDown, LuGlobe } from "react-icons/lu";
import { Box, HStack, Text } from "@chakra-ui/react";
import { keyboardClick } from "@/core/utils/a11y";

const languages = {
  en: { label: "English", code: "EN" },
  ar: { label: "العربية", code: "AR" },
};

export default function LanguageSwitcher() {
  const { i18n } = useTranslation();
  const [open, setOpen] = useState(false);
  const [isSwitching, setIsSwitching] = useState(false);
  const ref = useRef<HTMLDivElement>(null);

  const currentLang = languages[i18n.language as keyof typeof languages];
  const changeLanguage = (lang: string) => {
    setIsSwitching(true);

    setTimeout(() => {
      const dir = lang === "ar" ? "rtl" : "ltr";

      i18n.changeLanguage(lang);
      document.documentElement.dir = dir;
      document.body.classList.remove("rtl", "ltr");
      document.body.classList.add(dir);

      setIsSwitching(false);
      setOpen(false);
    }, 200);
  };

  useEffect(() => {
    if (isSwitching) {
      document.body.style.transition = "all 0.2s ease";
      document.body.style.opacity = "0";
    } else {
      document.body.style.opacity = "1";
    }
  }, [isSwitching]);
  useEffect(() => {
    if (i18n.language.includes("-")) {
      i18n.changeLanguage("en");
    }
    document.documentElement.dir = i18n.dir();
    document.body.classList.remove("rtl", "ltr");
    document.body.classList.add(i18n.dir());
  }, []);

  useEffect(() => {
    const handleClickOutside = (e: MouseEvent) => {
      if (ref.current && !ref.current.contains(e.target as Node)) {
        setOpen(false);
      }
    };
    document.addEventListener("mousedown", handleClickOutside);
    return () => document.removeEventListener("mousedown", handleClickOutside);
  }, []);

  return (
    <Box ref={ref} position="relative" w="full">
      <HStack
        as="button"
        w="full"
        px={3}
        py={1.5}
        borderWidth="1px"
        borderRadius="md"
        justifyContent="space-between"
        cursor="pointer"
        onClick={() => setOpen((o) => !o)}
        _hover={{ bg: "gray.50" }}
        bg="gray.100"
      >
        <HStack>
          <LuGlobe />
          <Text fontSize="sm">{currentLang?.label}</Text>
        </HStack>
        <HStack>
          <Text fontWeight="normal" fontSize="xs" color="gray.500">
            {currentLang?.code}
          </Text>
          <LuChevronDown
            size={14}
            style={{
              transform: open ? "rotate(180deg)" : "rotate(0deg)",
              transition: "transform 0.15s",
            }}
          />
        </HStack>
      </HStack>

      {open && (
        <Box
          position="absolute"
          top="calc(100% + 4px)"
          left={0}
          w="full"
          bg="white"
          borderWidth="1px"
          borderRadius="md"
          overflow="hidden"
          zIndex="dropdown"
          boxShadow="sm"
        >
          {Object.entries(languages).map(([lang, { label, code }], i) => (
            <HStack
              key={lang}
              px={3}
              py={2}
              justifyContent="space-between"
              cursor="pointer"
              bg={i18n.language === lang ? "gray.50" : "white"}
              _hover={{ bg: "gray.50" }}
              {...keyboardClick} onClick={() => changeLanguage(lang)}
              borderTopWidth={i > 0 ? "1px" : 0}
            >
              <Text fontSize="sm">{label}</Text>
              <Text fontSize="xs" color="gray.500">
                {code}
              </Text>
            </HStack>
          ))}
        </Box>
      )}
    </Box>
  );
}
