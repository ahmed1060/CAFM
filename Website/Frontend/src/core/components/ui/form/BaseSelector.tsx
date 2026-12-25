// this for select from multiple "not drop-down" style

import {
  VStack,
  SimpleGrid,
  Input,
  Text,
  HStack,
  IconButton,
  Button,
  GridItem,
  Box,
} from "@chakra-ui/react";
import { Checkbox } from "@/core/components/ui/checkbox";
import BaseCard from "@/core/components/ui/cards/BaseCard";
import BaseField from "@/core/components/ui/form/BaseField";
import { useState } from "react";
import { useTranslation } from "react-i18next";
import { LuPlus, LuX } from "react-icons/lu";
import { a11yLabel, keyboardClick } from "@/core/utils/a11y";

interface BaseSelectorProps {
  value: string[];
  onChange: (value: string[]) => void;
  title: string;
  description: string;
  commonOptions: string[];
  addCustomLabel?: string;
  selectedLabel?: string;
  placeholder?: string;
  colorPalette?: string;
}

export default function BaseSelector({
  value,
  onChange,
  title,
  description,
  commonOptions,
  addCustomLabel,
  selectedLabel,
  placeholder,
  colorPalette = "orange",
}: BaseSelectorProps) {
  const { t } = useTranslation("translation");
  const [customInput, setCustomInput] = useState("");

  const toggleOption = (option: string) => {
    const newValue = [...value];
    const index = newValue.indexOf(option);
    if (index > -1) {
      newValue.splice(index, 1);
    } else {
      newValue.push(option);
    }
    onChange(newValue);
  };

  const addCustomItem = () => {
    const itemToAdd = customInput.trim();
    if (itemToAdd && !value.includes(itemToAdd)) {
      onChange([...value, itemToAdd]);
      setCustomInput("");
    }
  };

  const removeItem = (item: string) => {
    onChange(value.filter((i) => i !== item));
  };

  return (
    <BaseCard title={title} description={description}>
      <VStack align="stretch" gap={6} pt="4">
        <SimpleGrid columns={{ base: 1, sm: 2, md: 3, lg: 4 }} gap={2}>
          {commonOptions.map((option) => {
            const isSelected = value.includes(option);
            return (
              <Box
                key={option}
                p={2}
                borderWidth="1px"
                borderRadius="md"
                cursor="pointer"
                {...keyboardClick} onClick={() => toggleOption(option)}
                borderColor={isSelected ? `${colorPalette}.500` : "gray.200"}
                bg={isSelected ? `${colorPalette}.50` : "transparent"}
                transition="all 0.2s"
                _hover={{ borderColor: `${colorPalette}.300` }}>
                <HStack justify="space-between">
                  <Text fontSize="sm" fontWeight="medium">
                    {option}
                  </Text>
                  <Checkbox
                    colorPalette={colorPalette}
                    checked={isSelected}
                    hidden
                  />
                </HStack>
              </Box>
            );
          })}

          <GridItem colSpan={{ base: 1, sm: 2, md: 3, lg: 4 }}>
            <BaseField label={addCustomLabel || t("form.add_custom")}>
              <HStack w="full">
                <Input
                  placeholder={placeholder || t("form.placeholder_custom")}
                  value={customInput}
                  onChange={(e) => setCustomInput(e.target.value)}
                  onKeyDown={(e) => {
                    if (e.key === "Enter") {
                      e.preventDefault();
                      addCustomItem();
                    }
                  }}
                />
                <Button aria-label={a11yLabel("add")} onClick={addCustomItem} variant="outline">
                  <LuPlus size={18} />
                </Button>
              </HStack>
            </BaseField>
          </GridItem>
        </SimpleGrid>

        {value.length > 0 && (
          <VStack align="stretch" gap={3}>
            <Text fontWeight="bold" fontSize="sm">
              {selectedLabel || t("form.selected_items")}
            </Text>
            <SimpleGrid columns={{ base: 1, sm: 2, md: 3, lg: 4 }} gap={3}>
              {value.map((item) => (
                <HStack
                  key={item}
                  ps={2}
                  bg={`${colorPalette}.50`}
                  color={`${colorPalette}.700`}
                  borderRadius="md"
                  justify="space-between"
                  borderWidth="1px"
                  rounded="full"
                  border="none"
                  w="fit">
                  <Text fontSize="xs" fontWeight="medium">
                    {item}
                  </Text>
                  <IconButton
                    aria-label={t("form.remove_item")}
                    variant="ghost"
                    size="xs"
                    colorPalette={colorPalette}
                    onClick={() => removeItem(item)}>
                    <LuX size={14} />
                  </IconButton>
                </HStack>
              ))}
            </SimpleGrid>
          </VStack>
        )}
      </VStack>
    </BaseCard>
  );
}
