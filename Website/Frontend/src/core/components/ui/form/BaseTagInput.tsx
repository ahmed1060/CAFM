import { useTranslation } from "react-i18next";
import {
  VStack,
  Input,
  Text,
  HStack,
  IconButton,
  Button,
  SimpleGrid,
} from "@chakra-ui/react";
import { useState } from "react";
import { LuPlus, LuX } from "react-icons/lu";
import BaseField from "@/core/components/ui/form/BaseField";
import { a11yLabel } from "@/core/utils/a11y";
interface BaseTagInputProps {
  value: string[];
  onChange: (value: string[]) => void;
  label: string;
  placeholder?: string;
  error?: string;
  colorPalette?: string;
}

export default function BaseTagInput({
  value,
  onChange,
  label,
  placeholder,
  error,
  colorPalette = "brand",
}: BaseTagInputProps) {
  const { t } = useTranslation();
  const [inputValue, setInputValue] = useState("");

  const addItem = () => {
    const itemToAdd = inputValue.trim();
    if (itemToAdd && !value.includes(itemToAdd)) {
      onChange([...value, itemToAdd]);
      setInputValue("");
    }
  };

  const removeItem = (item: string) => {
    onChange(value.filter((i) => i !== item));
  };

  return (
    <VStack align="stretch" gap={2}>
      <BaseField label={label} error={error}>
        <HStack w="full">
          <Input
            placeholder={placeholder}
            value={inputValue}
            onChange={(e) => setInputValue(e.target.value)}
            onKeyDown={(e) => {
              if (e.key === "Enter") {
                e.preventDefault();
                addItem();
              }
            }}
          />
          <Button aria-label={a11yLabel("add")} onClick={addItem} variant="outline" height="full">
            <LuPlus size={18} />
          </Button>
        </HStack>
      </BaseField>

      {value.length > 0 && (
        <SimpleGrid columns={{ base: 1, sm: 2, md: 3 }} gap={2}>
          {value.map((item) => (
            <HStack
              key={item}
              px={3}
              py={1}
              bg={`${colorPalette}.50`}
              color={`${colorPalette}.700`}
              borderRadius="full"
              justify="space-between"
              borderWidth="1px"
              borderColor={`${colorPalette}.100`}
            >
              <Text fontSize="xs" fontWeight="medium">
                {item}
              </Text>
              <IconButton
                aria-label={t("form.remove_item")}
                variant="ghost"
                size="xs"
                colorPalette={colorPalette}
                onClick={() => removeItem(item)}
              >
                <LuX size={14} />
              </IconButton>
            </HStack>
          ))}
        </SimpleGrid>
      )}
    </VStack>
  );
}
