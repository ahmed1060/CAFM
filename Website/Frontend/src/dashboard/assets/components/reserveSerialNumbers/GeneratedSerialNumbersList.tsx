import { Button, HStack, Text, VStack } from "@chakra-ui/react";

export default function GeneratedSerialNumbersList() {
  return (
    <VStack alignItems="stretch">
      <HStack>
        <VStack>
          <Text>Generated Serial Numbers</Text>
          <Text>332 serial numbers ready for import</Text>
        </VStack>
        <HStack>
          <Button>Copy All</Button>
          <Button>Download CSV</Button>
        </HStack>
      </HStack>
    </VStack>
  );
}
