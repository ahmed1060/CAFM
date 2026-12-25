import { useTranslation } from "react-i18next";
import { LuChevronDown, LuGlobe } from "react-icons/lu";
import { Button, HStack, Menu, Text } from "@chakra-ui/react";

const languages = {
  en: { label: "English", code: "EN" },
  ar: { label: "العربية", code: "AR" },
};

export default function LanguageSwitcher() {
  const { i18n } = useTranslation();
  const currentLang = languages[i18n.language as keyof typeof languages];

  return (
    <Menu.Root positioning={{ sameWidth: true }}>
      <Menu.Trigger asChild>
        <Button
          variant="outline"
          w="full"
          h="auto"
          px={3}
          py={1.5}
          borderRadius="md"
          justifyContent="space-between"
          bg="gray.100"
          _hover={{ bg: "gray.50" }}
        >
          <HStack>
            <LuGlobe />
            <Text fontSize="sm">{currentLang?.label}</Text>
          </HStack>
          <HStack>
            <Text fontWeight="normal" fontSize="xs" color="gray.600">
              {currentLang?.code}
            </Text>
            <LuChevronDown size={14} />
          </HStack>
        </Button>
      </Menu.Trigger>
      <Menu.Positioner>
        <Menu.Content minW="0">
          <Menu.RadioItemGroup
            value={i18n.language}
            onValueChange={(e) => i18n.changeLanguage(e.value)}
          >
            {Object.entries(languages).map(([lang, { label }]) => (
              <Menu.RadioItem key={lang} value={lang} lang={lang}>
                {label}
                <Menu.ItemIndicator />
              </Menu.RadioItem>
            ))}
          </Menu.RadioItemGroup>
        </Menu.Content>
      </Menu.Positioner>
    </Menu.Root>
  );
}
