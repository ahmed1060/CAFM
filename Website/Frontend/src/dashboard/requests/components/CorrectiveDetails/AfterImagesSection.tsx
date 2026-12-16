import BaseCard from "@/core/components/ui/cards/BaseCard";
import {
  Box,
  Button,
  Dialog,
  Heading,
  HStack,
  Icon,
  Image,
  SimpleGrid,
  Skeleton,
  Text,
  VStack,
} from "@chakra-ui/react";
import { useState } from "react";
import { useTranslation } from "react-i18next";
import { LuChevronLeft, LuChevronRight } from "react-icons/lu";
import type { CorrectiveRequestType } from "../../types/requests.types";
import BaseDialog from "@/core/components/ui/dialogs/BaseDialog";
import { a11yLabel, keyboardClick } from "@/core/utils/a11y";

interface AfterImagesSectionProps {
  request?: CorrectiveRequestType;
  isLoading: boolean;
}

export const AfterImagesSection = ({
  request,
  isLoading,
}: AfterImagesSectionProps) => {
  const { t } = useTranslation("requests");

  const [selectedIndex, setSelectedIndex] = useState<number | null>(null);

  const media = request?.media ?? [];
  const isOpen = selectedIndex !== null;
  const currentImage = selectedIndex !== null ? media[selectedIndex] : null;

  const handlePrev = () => {
    setSelectedIndex((prev) =>
      prev !== null ? (prev - 1 + media.length) % media.length : null,
    );
  };

  const handleNext = () => {
    setSelectedIndex((prev) =>
      prev !== null ? (prev + 1) % media.length : null,
    );
  };

  // keyboard keys navigation
  const handleKeyDown = (e: React.KeyboardEvent) => {
    if (e.key === "ArrowRight") handleNext();
    if (e.key === "ArrowLeft") handlePrev();
    if (e.key === "Escape") setSelectedIndex(null);
  };

  if (!request?.media || request.media.length === 0) return null;

  return (
    <BaseCard>
      {/* images grid box */}
      <VStack alignItems="stretch" gap={6}>
        <Heading size="md">{t("corrective.details.related_images")}</Heading>

        {isLoading ? (
          <SimpleGrid columns={{ base: 2, md: 4, lg: 6 }} gap={4}>
            {[1, 2, 3, 4, 5, 6].map((i) => (
              <Skeleton key={i} h="150px" rounded="md" />
            ))}
          </SimpleGrid>
        ) : (
          <SimpleGrid columns={{ base: 1, md: 2, lg: 3 }} gap={4}>
            {media.map((item, index) => (
              <Box
                key={item.id}
                rounded="md"
                overflow="hidden"
                border="1px solid"
                borderColor="gray.200"
                cursor="pointer"
                position="relative"
                role="group"
                onClick={() => setSelectedIndex(index)}
                transition="all 0.2s"
                _hover={{ boxShadow: "lg", borderColor: "blue.300" }}
              >
                <Image
                  src={item.file_url}
                  alt="request media"
                  objectFit="cover"
                  h="200px"
                  w="full"
                  transition="transform 0.3s"
                  _groupHover={{ transform: "scale(1.04)" }}
                />
                {/* Hover overlay */}
                <Box
                  position="absolute"
                  inset={0}
                  bg="blackAlpha.400"
                  opacity={0}
                  _groupHover={{ opacity: 1 }}
                  transition="opacity 0.2s"
                  display="flex"
                  alignItems="center"
                  justifyContent="center"
                >
                  <Text color="white" fontSize="sm" fontWeight="semibold">
                    {t(
                      "corrective.details.click_to_preview",
                      "Click to preview",
                    )}
                  </Text>
                </Box>
              </Box>
            ))}
          </SimpleGrid>
        )}
      </VStack>

      {/* dialog image show  */}
      <BaseDialog
        open={isOpen}
        title={t("corrective.details.related_images")}
        onOpenChange={(e) => {
          if (!e.open) setSelectedIndex(null);
        }}
        size="xl"
      >
        <Dialog.Content
          bg="gray.900"
          borderRadius="2xl"
          overflow="hidden"
          maxW="800px"
          onKeyDown={handleKeyDown}
          tabIndex={0}
          outline="none"
        >
          {/* Image */}
          <Dialog.Body p={0} position="relative" maxW="800px" maxH="70vh">
            <a
              href={currentImage?.file_url}
              target="_blank"
              rel="noopener noreferrer"
            >
              <Image
                src={currentImage?.file_url}
                alt="preview"
                objectFit="contain"
                w="full"
                maxH="600px"
                minH="600px"
              />
            </a>

            {media.length > 1 && (
              <>
                <Button aria-label={a11yLabel("previous")}
                  position="absolute"
                  left={3}
                  top="50%"
                  transform="translateY(-50%)"
                  onClick={handlePrev}
                  variant="ghost"
                  color="white"
                  bg="blackAlpha.500"
                  _hover={{ bg: "blackAlpha.700" }}
                  rounded="full"
                  p={0}
                  minW="10"
                  h="10"
                >
                  <Icon as={LuChevronLeft} boxSize={5} />
                </Button>
                <Button aria-label={a11yLabel("next")}
                  position="absolute"
                  right={3}
                  top="50%"
                  transform="translateY(-50%)"
                  onClick={handleNext}
                  variant="ghost"
                  color="white"
                  bg="blackAlpha.500"
                  _hover={{ bg: "blackAlpha.700" }}
                  rounded="full"
                  p={0}
                  minW="10"
                  h="10"
                >
                  <Icon as={LuChevronRight} boxSize={5} />
                </Button>
              </>
            )}
          </Dialog.Body>
          {/* Thumbnail strip */}
          {media.length > 1 && (
            <Dialog.Footer
              px={4}
              py={3}
              bg="blackAlpha.400"
              justifyContent="center"
            >
              <HStack gap={2} overflowX="auto" maxW="full" pb={1}>
                {media.map((item, index) => (
                  <Box
                    key={item.id}
                    {...keyboardClick} onClick={() => setSelectedIndex(index)}
                    cursor="pointer"
                    rounded="md"
                    overflow="hidden"
                    border="2px solid"
                    borderColor={
                      selectedIndex === index ? "blue.400" : "transparent"
                    }
                    opacity={selectedIndex === index ? 1 : 0.5}
                    _hover={{ opacity: 1 }}
                    transition="all 0.2s"
                    flexShrink={0}
                  >
                    <Image
                      src={item.file_url}
                      alt={`thumb-${index}`}
                      objectFit="cover"
                      w="56px"
                      h="44px"
                    />
                  </Box>
                ))}
              </HStack>
            </Dialog.Footer>
          )}
        </Dialog.Content>
      </BaseDialog>
    </BaseCard>
  );
};
